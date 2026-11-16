<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;

class BusinessDayCalculator
{
    /**
     * Calculate due date by adding business days (skip weekends + national holidays)
     * Inclusive counting: start date counts as day 1 if it's a business day.
     * If start date is weekend/holiday, advance to next business day and count that as day 1.
     */
    public static function addBusinessDays(Carbon $startDate, int $businessDays): Carbon
    {
        if ($businessDays <= 0) {
            return $startDate->copy();
        }

        $date = $startDate->copy();
        $added = 0;
        $holidays = self::getHolidaysForYearRange($date->year, $date->copy()->addDays($businessDays * 2)->year);

        // Inclusive: check start date first
        if (!$date->isWeekend() && !self::isHoliday($date, $holidays)) {
            $added++;
        }

        while ($added < $businessDays) {
            $date->addDay();

            // Skip weekends (Saturday = 6, Sunday = 0 in Carbon)
            if ($date->isWeekend()) {
                continue;
            }

            // Skip national holidays
            if (self::isHoliday($date, $holidays)) {
                continue;
            }

            $added++;
        }

        return $date;
    }

    /**
     * Calculate due date by adding calendar days (including weekends/holidays),
     * then forward to the next workday if the result lands on weekend or holiday.
     */
    public static function addCalendarDaysForward(Carbon $startDate, int $days): Carbon
    {
        if ($days <= 0) {
            return $startDate->copy();
        }

        $date = $startDate->copy()->addDays($days);

        // Load holidays for the relevant range
        $holidays = self::getHolidaysForYearRange(
            $date->year,
            $date->copy()->addDays(14)->year // look ahead up to 2 weeks
        );

        // Forward until a workday (not weekend and not holiday)
        while ($date->isWeekend() || self::isHoliday($date, $holidays)) {
            $date->addDay();
        }

        return $date;
    }

    /**
     * Check if a date is a national holiday
     */
    public static function isHoliday(Carbon $date, ?array $holidays = null): bool
    {
        $dateStr = $date->format('Y-m-d');

        if ($holidays !== null) {
            return in_array($dateStr, $holidays);
        }

        // Use cache to avoid repeated DB/service calls
        return Cache::remember("holiday_check_{$dateStr}", 3600, function () use ($dateStr) {
            $year = Carbon::parse($dateStr)->year;
            $holidayService = app(HolidayService::class);
            $holidayDates = $holidayService->getHolidayDates($year);
            return in_array($dateStr, $holidayDates);
        });
    }

    /**
     * Get holiday dates for a year range (for batch calculation)
     */
    private static function getHolidaysForYearRange(int $startYear, int $endYear): array
    {
        $allHolidays = [];
        $holidayService = app(HolidayService::class);

        for ($year = $startYear; $year <= $endYear; $year++) {
            $cacheKey = "holidays_{$year}";
            $holidays = Cache::remember($cacheKey, 86400, function () use ($holidayService, $year) {
                return $holidayService->getHolidayDates($year);
            });
            $allHolidays = array_merge($allHolidays, $holidays);
        }

        return $allHolidays;
    }

    /**
     * Calculate due date from invoice date with standard TOP (Tempo Pembayaran)
     * Standard options: 30, 45, 60 business days
     */
    public static function calculateDueDate(Carbon $invoiceDate, int $topDays = 30): Carbon
    {
        return self::addBusinessDays($invoiceDate, $topDays);
    }

    /**
     * Get available TOP options with their calculated due dates
     */
    public static function getTopOptions(Carbon $invoiceDate): array
    {
        $options = [30, 45, 60];
        $results = [];

        foreach ($options as $days) {
            $dueDate = self::calculateDueDate($invoiceDate, $days);
            $results[] = [
                'top_days' => $days,
                'label' => "TOP {$days} Hari Kerja",
                'due_date' => $dueDate->format('Y-m-d'),
                'due_date_formatted' => $dueDate->translatedFormat('d F Y'),
            ];
        }

        return $results;
    }

    /**
     * Get the recommended TOP (most common for Indonesian business)
     */
    public static function getRecommendedTop(Carbon $invoiceDate): array
    {
        // Most common in Indonesia: 30 business days
        return self::getTopOptions($invoiceDate)[0] ?? [
            'top_days' => 30,
            'label' => 'TOP 30 Hari Kerja (Rekomendasi)',
            'due_date' => self::calculateDueDate($invoiceDate, 30)->format('Y-m-d'),
            'due_date_formatted' => self::calculateDueDate($invoiceDate, 30)->translatedFormat('d F Y'),
        ];
    }

    /**
     * Calculate business days between two dates
     */
    public static function countBusinessDays(Carbon $startDate, Carbon $endDate): int
    {
        if ($startDate->gt($endDate)) {
            return 0;
        }

        $holidays = self::getHolidaysForYearRange($startDate->year, $endDate->year);
        $count = 0;

        $period = CarbonPeriod::create($startDate->copy(), $endDate->copy());
        foreach ($period as $date) {
            if (!$date->isWeekend() && !self::isHoliday($date, $holidays)) {
                $count++;
            }
        }

        return $count;
    }
}