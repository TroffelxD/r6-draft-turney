<?php

namespace App\Console\Commands;

use App\Services\R6Data\ImportManager;
use Illuminate\Console\Command;
use Throwable;

class ImportR6Data extends Command
{
    protected $signature = 'r6:import
        {--year=}
        {--from=2017}
        {--to=2026}';

    protected $description =
        'Import historical Rainbow Six esports data';

    public function handle(
        ImportManager $manager
    ): int {
        try {

            if ($this->option('year')) {

                $year = (int) $this->option('year');

                return $this->importYear(
                    $manager,
                    $year
                );
            }

            $from = (int) $this->option('from');
            $to = (int) $this->option('to');

            for ($year = $from; $year <= $to; $year++) {

                $result = $this->importYear(
                    $manager,
                    $year
                );

                if ($result !== self::SUCCESS) {
                    return $result;
                }
            }

            return self::SUCCESS;

        } catch (Throwable $exception) {

            $this->newLine();

            $this->error(
                'R6 import failed.'
            );

            $this->error(
                $exception->getMessage()
            );

            if ($this->output->isVerbose()) {
                $this->newLine();

                $this->line(
                    $exception->getTraceAsString()
                );
            }

            return self::FAILURE;
        }
    }

    private function importYear(
        ImportManager $manager,
        int $year
    ): int {
        $this->newLine();

        $this->info(
            "=== R6 Import {$year} ==="
        );

        $result = $manager->importYear(
            $year,
            function (string $message): void {
                $this->line(
                    "  {$message}"
                );
            }
        );

        $this->newLine();

        $this->info(
            "Events imported: {$result['events']}"
        );

        $this->info(
            "Teams imported: {$result['rosters']}"
        );

        $this->info(
            "Player stats imported: {$result['stats']}"
        );

        return self::SUCCESS;
    }
}