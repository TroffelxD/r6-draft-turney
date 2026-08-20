<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ImportR6Data extends Command
{
    protected $signature = 'r6:import
        {--year= : Only import one specific year}
        {--from=2017 : Start year}
        {--to=2026 : End year}
        {--source=all : Data source}
        {--fresh : Clear imported R6 event data first}';

    protected $description =
        'Import historical Rainbow Six esports data';

    public function handle(): int
    {
        $from = (int) $this->option('from');
        $to = (int) $this->option('to');

        if ($this->option('year')) {
            $from = $to = (int) $this->option('year');
        }

        $this->info(
            "Importing Rainbow Six data {$from}-{$to}"
        );

        for ($year = $from; $year <= $to; $year++) {

            $this->newLine();

            $this->info("Year {$year}");

            /*
             * Wird gleich durch unseren
             * Import-Service ersetzt.
             */

        }

        $this->newLine();

        $this->info('Import finished.');

        return self::SUCCESS;
    }
}