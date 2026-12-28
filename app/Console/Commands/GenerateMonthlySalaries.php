<?php

namespace App\Console\Commands;

use App\Services\SalaryCalculationService;
use Illuminate\Console\Command;

class GenerateMonthlySalaries extends Command
{
    protected $signature = 'erp:generate-monthly-salaries {--month= : Salary month in YYYY-MM format}';

    protected $description = 'Generate or refresh salary records for all active teachers and staff';

    public function handle(SalaryCalculationService $service): int
    {
        $month = $this->option('month') ?: now()->subMonth()->format('Y-m');

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $this->error('Month must be in YYYY-MM format.');

            return self::FAILURE;
        }

        $count = $service->calculateAndStoreAllForMonth($month);
        $this->info("Generated or updated {$count} salary records for {$month}.");

        return self::SUCCESS;
    }
}
