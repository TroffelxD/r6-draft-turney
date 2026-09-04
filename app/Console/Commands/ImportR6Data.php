<?php

namespace App\Console\Commands;

use App\Services\R6Data\ImportManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportR6Data extends Command
{
    protected $signature = 'r6:import
        {year? : Optional year to import}';

    protected $description =
        'Import normalized Rainbow Six esports data';

    public function handle(
        ImportManager $importManager
    ): int {
        $requestedYear = $this->argument('year');

        if ($requestedYear !== null) {
            return $this->importYear(
                (int) $requestedYear,
                $importManager
            );
        }

        $basePath = storage_path(
            'app/r6-data/normalized'
        );

        if (!File::isDirectory($basePath)) {
            $this->error(
                "R6 data directory does not exist: {$basePath}"
            );

            return self::FAILURE;
        }

        $years = collect(
            File::directories($basePath)
        )
            ->map(
                fn (string $directory) =>
                    basename($directory)
            )
            ->filter(
                fn (string $name) =>
                    ctype_digit($name)
            )
            ->map(
                fn (string $year) =>
                    (int) $year
            )
            ->sort()
            ->values();

        if ($years->isEmpty()) {
            $this->error(
                'No normalized year directories found.'
            );

            return self::FAILURE;
        }

        foreach ($years as $year) {
            $result = $this->importYear(
                $year,
                $importManager
            );

            if ($result !== self::SUCCESS) {
                return $result;
            }
        }

        $this->newLine();

        $this->info(
            'R6 import completed.'
        );

        return self::SUCCESS;
    }

    private function importYear(
        int $year,
        ImportManager $importManager
    ): int {
        $this->newLine();

        $this->info(
            "=== R6 Import {$year} ==="
        );

        $path = storage_path(
            "app/r6-data/normalized/{$year}"
        );

        if (!File::isDirectory($path)) {
            $this->error(
                "R6 data directory does not exist: {$path}"
            );

            return self::FAILURE;
        }

        try {
            $importManager->importYear(
                $year
            );
        } catch (\Throwable $exception) {
            $this->error(
                'R6 import failed.'
            );

            $this->error(
                $exception->getMessage()
            );

            return self::FAILURE;
        }

        $this->info(
            "R6 {$year} imported successfully."
        );

        return self::SUCCESS;
    }
}