<?php

namespace App\Console\Commands;

use App\Models\NationalHoliday;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FetchHolidays extends Command
{
    protected $signature = 'holidays:fetch {year?} {--force : Overwrite existing data}';
    protected $description = 'Fetch Indonesian national holidays from API and store locally';

    private const API_ENDPOINTS = [
        'https://api-harilibur.vercel.app/api?year={year}',
        'https://dayoffapi.vercel.app/api?year={year}',
        'https://libur-api.vercel.app/api?year={year}',
        'https://raw.githubusercontent.com/kholidays/indonesia/main/data/{year}.json',
    ];

    private const FALLBACK_HOLIDAYS = [
        2024 => [
            ['date' => '2024-01-01', 'name' => 'Tahun Baru Masehi', 'type' => 'national'],
            ['date' => '2024-02-10', 'name' => 'Tahun Baru Imlek', 'type' => 'religious'],
            ['date' => '2024-03-11', 'name' => 'Hari Raya Nyepi', 'type' => 'religious'],
            ['date' => '2024-03-29', 'name' => 'Wafat Isa Al Masih', 'type' => 'religious'],
            ['date' => '2024-04-08', 'name' => 'Hari Raya Idul Fitri 1445 H', 'type' => 'religious'],
            ['date' => '2024-04-09', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2024-04-10', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2024-04-11', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2024-04-12', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2024-05-01', 'name' => 'Hari Buruh Internasional', 'type' => 'national'],
            ['date' => '2024-05-09', 'name' => 'Kenaikan Isa Al Masih', 'type' => 'religious'],
            ['date' => '2024-05-23', 'name' => 'Hari Raya Waisak 2567 BE', 'type' => 'religious'],
            ['date' => '2024-06-01', 'name' => 'Hari Lahir Pancasila', 'type' => 'national'],
            ['date' => '2024-06-17', 'name' => 'Hari Raya Idul Adha 1445 H', 'type' => 'religious'],
            ['date' => '2024-07-07', 'name' => 'Tahun Baru Islam 1446 H', 'type' => 'religious'],
            ['date' => '2024-08-17', 'name' => 'Hari Kemerdekaan RI', 'type' => 'national'],
            ['date' => '2024-09-16', 'name' => 'Maulid Nabi Muhammad SAW', 'type' => 'religious'],
            ['date' => '2024-12-25', 'name' => 'Hari Raya Natal', 'type' => 'religious'],
            ['date' => '2024-12-26', 'name' => 'Cuti Bersama Natal', 'type' => 'joint_leave'],
        ],
        2025 => [
            ['date' => '2025-01-01', 'name' => 'Tahun Baru Masehi', 'type' => 'national'],
            ['date' => '2025-01-29', 'name' => 'Tahun Baru Imlek 2576 Kongzili', 'type' => 'religious'],
            ['date' => '2025-03-29', 'name' => 'Hari Raya Nyepi Tahun Baru Saka 1947', 'type' => 'religious'],
            ['date' => '2025-03-31', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2025-04-01', 'name' => 'Hari Raya Idul Fitri 1446 H', 'type' => 'religious'],
            ['date' => '2025-04-02', 'name' => 'Hari Raya Idul Fitri 1446 H', 'type' => 'religious'],
            ['date' => '2025-04-03', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2025-04-04', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2025-05-01', 'name' => 'Hari Buruh Internasional', 'type' => 'national'],
            ['date' => '2025-05-12', 'name' => 'Hari Raya Waisak 2569 BE', 'type' => 'religious'],
            ['date' => '2025-05-29', 'name' => 'Kenaikan Isa Al Masih', 'type' => 'religious'],
            ['date' => '2025-06-01', 'name' => 'Hari Lahir Pancasila', 'type' => 'national'],
            ['date' => '2025-06-07', 'name' => 'Hari Raya Idul Adha 1446 H', 'type' => 'religious'],
            ['date' => '2025-06-27', 'name' => 'Tahun Baru Islam 1447 H', 'type' => 'religious'],
            ['date' => '2025-08-17', 'name' => 'Hari Kemerdekaan RI', 'type' => 'national'],
            ['date' => '2025-09-05', 'name' => 'Maulid Nabi Muhammad SAW', 'type' => 'religious'],
            ['date' => '2025-12-25', 'name' => 'Hari Raya Natal', 'type' => 'religious'],
            ['date' => '2025-12-26', 'name' => 'Cuti Bersama Natal', 'type' => 'joint_leave'],
        ],
        2026 => [
            ['date' => '2026-01-01', 'name' => 'Tahun Baru Masehi', 'type' => 'national'],
            ['date' => '2026-02-17', 'name' => 'Tahun Baru Imlek', 'type' => 'religious'],
            ['date' => '2026-03-19', 'name' => 'Hari Raya Nyepi', 'type' => 'religious'],
            ['date' => '2026-03-20', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2026-03-23', 'name' => 'Hari Raya Idul Fitri 1447 H', 'type' => 'religious'],
            ['date' => '2026-03-24', 'name' => 'Hari Raya Idul Fitri 1447 H', 'type' => 'religious'],
            ['date' => '2026-03-25', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2026-03-26', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2026-03-27', 'name' => 'Cuti Bersama Idul Fitri', 'type' => 'joint_leave'],
            ['date' => '2026-04-03', 'name' => 'Wafat Isa Al Masih', 'type' => 'religious'],
            ['date' => '2026-05-01', 'name' => 'Hari Buruh Internasional', 'type' => 'national'],
            ['date' => '2026-05-14', 'name' => 'Kenaikan Isa Al Masih', 'type' => 'religious'],
            ['date' => '2026-05-31', 'name' => 'Hari Raya Waisak', 'type' => 'religious'],
            ['date' => '2026-06-01', 'name' => 'Hari Lahir Pancasila', 'type' => 'national'],
            ['date' => '2026-06-27', 'name' => 'Hari Raya Idul Adha', 'type' => 'religious'],
            ['date' => '2026-07-17', 'name' => 'Tahun Baru Islam 1448 H', 'type' => 'religious'],
            ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan RI', 'type' => 'national'],
            ['date' => '2026-09-26', 'name' => 'Maulid Nabi Muhammad SAW', 'type' => 'religious'],
            ['date' => '2026-12-25', 'name' => 'Hari Raya Natal', 'type' => 'religious'],
            ['date' => '2026-12-26', 'name' => 'Cuti Bersama Natal', 'type' => 'joint_leave'],
        ],
    ];

    public function handle()
    {
        $year = $this->argument('year') ?? Carbon::now()->year;
        $force = $this->option('force');

        $this->info("Fetching holidays for year: {$year}");

        // Try API endpoints first
        $holidays = $this->fetchFromAPI($year);

        // Fallback to hardcoded data
        if (empty($holidays)) {
            $this->warn('API unavailable, using fallback data...');
            $holidays = $this->getFallbackHolidays($year);
        }

        if (empty($holidays)) {
            $this->error('No holiday data available for year ' . $year);
            return Command::FAILURE;
        }

        $saved = $this->storeHolidays($year, $holidays, $force);
        $this->info("Saved {$saved} holidays for {$year}");

        return Command::SUCCESS;
    }

    private function fetchFromAPI(int $year): array
    {
        foreach (self::API_ENDPOINTS as $endpoint) {
            $url = str_replace('{year}', $year, $endpoint);
            try {
                $this->line("Trying: {$url}");
                $response = Http::timeout(10)->get($url);

                if ($response->successful()) {
                    $data = $response->json();
                    $holidays = $this->normalizeAPIResponse($data, $year);
                    if (!empty($holidays)) {
                        $this->info("Success from: {$url}");
                        return $holidays;
                    }
                }
            } catch (\Exception $e) {
                $this->line("Failed: {$url} - " . $e->getMessage());
                continue;
            }
        }
        return [];
    }

    private function normalizeAPIResponse(mixed $data, int $year): array
    {
        // Handle different API response formats
        $items = [];

        if (isset($data['data']) && is_array($data['data'])) {
            $items = $data['data'];
        } elseif (isset($data['holidays']) && is_array($data['holidays'])) {
            $items = $data['holidays'];
        } elseif (is_array($data)) {
            $items = $data;
        }

        $normalized = [];
        foreach ($items as $item) {
            // Support various field names
            $date = $item['date'] ?? $item['tanggal'] ?? $item['holiday_date'] ?? null;
            $name = $item['name'] ?? $item['nama'] ?? $item['holiday_name'] ?? null;
            $type = $item['type'] ?? $item['tipe'] ?? 'national';
            $isJointLeave = $item['is_joint_leave'] ?? $item['isJointLeave'] ?? ($type === 'joint_leave');

            if ($date && $name) {
                // Ensure date is in correct format
                try {
                    $carbonDate = Carbon::parse($date);
                    if ($carbonDate->year === $year) {
                        $normalized[] = [
                            'date' => $carbonDate->format('Y-m-d'),
                            'name' => $name,
                            'type' => $type,
                            'is_joint_leave' => (bool) $isJointLeave,
                        ];
                    }
                } catch (\Exception) {
                    continue;
                }
            }
        }

        return $normalized;
    }

    private function getFallbackHolidays(int $year): array
    {
        return self::FALLBACK_HOLIDAYS[$year] ?? [];
    }

    private function storeHolidays(int $year, array $holidays, bool $force): int
    {
        if ($force) {
            NationalHoliday::forYear($year)->delete();
        }

        $saved = 0;
        foreach ($holidays as $holiday) {
            $exists = NationalHoliday::where('date', $holiday['date'])->exists();
            if ($exists && !$force) {
                continue;
            }

            NationalHoliday::updateOrCreate(
                ['date' => $holiday['date']],
                [
                    'name' => $holiday['name'],
                    'type' => $holiday['type'],
                    'is_joint_leave' => $holiday['is_joint_leave'] ?? ($holiday['type'] === 'joint_leave'),
                    'year' => $year,
                ]
            );
            $saved++;
        }

        return $saved;
    }
}