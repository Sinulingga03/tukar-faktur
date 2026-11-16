<?php

namespace App\Services;

use App\Models\NationalHoliday;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HolidayService
{
    private const GITHUB_BASE_URL = 'https://raw.githubusercontent.com/maventama/ID_Holidays/main';
    private const CACHE_PREFIX = 'national_holidays';
    private const CACHE_TTL = 86400; // 24 hours

    /**
     * Get holiday dates for a specific year (from cache or DB)
     */
    public function getHolidayDates(int $year): array
    {
        $cacheKey = self::CACHE_PREFIX . ".dates.$year";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($year) {
            // Try DB first
            $dates = NationalHoliday::forYear($year)
                ->where('type', '!=', 'joint_leave') // exclude joint leave if needed
                ->pluck('date')
                ->map(fn ($d) => $d->format('Y-m-d'))
                ->toArray();

            // If DB empty, try fetch from GitHub
            if (empty($dates)) {
                $this->syncYear($year);
                $dates = NationalHoliday::forYear($year)
                    ->pluck('date')
                    ->map(fn ($d) => $d->format('Y-m-d'))
                    ->toArray();
            }

            // Fallback to static list
            if (empty($dates)) {
                $dates = $this->getStaticHolidays($year);
            }

            return $dates;
        });
    }

    /**
     * Check if a date is a national holiday
     */
    public function isHoliday(string $date): bool
    {
        $year = Carbon::parse($date)->year;
        $dates = $this->getHolidayDates($year);

        return in_array($date, $dates);
    }

    /**
     * Sync holidays for a specific year from GitHub
     */
    public function syncYear(int $year): array
    {
        $url = self::GITHUB_BASE_URL . "/$year.json";
        
        try {
            $response = Http::timeout(10)->get($url);
            
            if (!$response->successful()) {
                Log::warning("Failed to fetch holidays for $year from GitHub", [
                    'status' => $response->status(),
                    'url' => $url,
                ]);
                return [];
            }

            $holidays = $response->json();
            
            if (!is_array($holidays)) {
                Log::warning("Invalid response format for $year", ['response' => $holidays]);
                return [];
            }

            $synced = 0;
            foreach ($holidays as $holiday) {
                $date = $holiday['tanggal'] ?? null;
                $name = $holiday['judul'] ?? null;
                $type = $this->mapType($holiday['jenis'] ?? '');
                $description = $holiday['deskripsi'] ?? null;

                if (!$date || !$name) {
                    continue;
                }

                NationalHoliday::updateOrCreate(
                    ['date' => $date],
                    [
                        'name' => $name,
                        'type' => $type,
                        'is_joint_leave' => $type === 'joint_leave',
                        'year' => $year,
                        'description' => $description,
                    ]
                );
                $synced++;
            }

            // Clear cache for this year
            Cache::forget(self::CACHE_PREFIX . ".dates.$year");

            Log::info("Synced $synced holidays for year $year");
            return ['synced' => $synced, 'year' => $year];

        } catch (\Exception $e) {
            Log::error("Error syncing holidays for $year: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Sync current year and next year
     */
    public function syncCurrentAndNext(): array
    {
        $currentYear = now()->year;
        $nextYear = $currentYear + 1;

        $results = [];
        $results[$currentYear] = $this->syncYear($currentYear);
        $results[$nextYear] = $this->syncYear($nextYear);

        return $results;
    }

    /**
     * Map Indonesian holiday type to standard type
     */
    private function mapType(string $indonesianType): string
    {
        $type = strtolower($indonesianType);
        
        if (str_contains($type, 'cuti bersama') || str_contains($type, 'joint leave')) {
            return 'joint_leave';
        }
        
        if (str_contains($type, 'agama') || str_contains($type, 'religi')) {
            return 'religious';
        }

        return 'national';
    }

    /**
     * Static fallback holidays (Indonesia 2024-2026)
     * Source: SKB 3 Menteri
     */
    private function getStaticHolidays(int $year): array
    {
        $staticHolidays = [
            2024 => [
                '2024-01-01', '2024-02-08', '2024-02-09', '2024-02-10', '2024-03-11',
                '2024-03-29', '2024-04-08', '2024-04-09', '2024-04-10', '2024-04-11',
                '2024-04-12', '2024-04-15', '2024-05-01', '2024-05-09', '2024-05-23',
                '2024-06-17', '2024-07-07', '2024-07-08', '2024-08-17', '2024-09-16',
                '2024-12-25',
            ],
            2025 => [
                '2025-01-01', '2025-01-27', '2025-01-28', '2025-01-29', '2025-03-28',
                '2025-03-29', '2025-03-30', '2025-03-31', '2025-04-01', '2025-04-02',
                '2025-04-03', '2025-04-04', '2025-04-05', '2025-04-06', '2025-05-01',
                '2025-05-12', '2025-05-29', '2025-06-06', '2025-06-07', '2025-06-27',
                '2025-07-06', '2025-08-17', '2025-09-05', '2025-12-25',
            ],
            2026 => [
                '2026-01-01', '2026-02-17', '2026-02-18', '2026-02-19', '2026-03-19',
                '2026-03-20', '2026-03-30', '2026-03-31', '2026-04-01', '2026-04-02',
                '2026-05-01', '2026-05-14', '2026-05-26', '2026-05-27', '2026-06-18',
                '2026-07-02', '2026-08-17', '2026-12-25',
            ],
        ];

        return $staticHolidays[$year] ?? [];
    }

    /**
     * Calculate due date based on business days (exclude weekends + holidays)
     */
    public function calculateDueDate(string $startDate, int $businessDays): string
    {
        $date = Carbon::parse($startDate);
        $added = 0;

        while ($added < $businessDays) {
            $date->addDay();
            
            // Skip weekends
            if ($date->isWeekend()) {
                continue;
            }

            // Skip holidays
            if ($this->isHoliday($date->format('Y-m-d'))) {
                continue;
            }

            $added++;
        }

        return $date->format('Y-m-d');
    }
}