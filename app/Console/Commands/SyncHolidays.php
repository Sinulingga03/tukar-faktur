<?php

namespace App\Console\Commands;

use App\Services\HolidayService;
use Illuminate\Console\Command;

class SyncHolidays extends Command
{
    protected $signature = 'holidays:sync 
                            {--year= : Sync specific year (default: current and next year)}
                            {--force : Force sync even if data exists}';

    protected $description = 'Sync national holidays from GitHub (maventama/ID_Holidays)';

    public function handle(HolidayService $holidayService): int
    {
        $year = $this->option('year') ? (int) $this->option('year') : null;

        if ($year) {
            $this->info("Syncing holidays for year $year...");
            $result = $holidayService->syncYear($year);
            
            if (empty($result)) {
                $this->error("Failed to sync year $year");
                return Command::FAILURE;
            }
            
            $this->info("Synced {$result['synced']} holidays for year {$result['year']}");
            return Command::SUCCESS;
        }

        $this->info('Syncing holidays for current and next year...');
        $results = $holidayService->syncCurrentAndNext();

        foreach ($results as $year => $result) {
            if (empty($result)) {
                $this->warn("No data synced for year $year (may not be available yet)");
            } else {
                $this->info("Year $year: {$result['synced']} holidays synced");
            }
        }

        $this->info('Holiday sync completed.');
        return Command::SUCCESS;
    }
}