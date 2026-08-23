<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BuildR6EventCatalog extends Command
{
    protected $signature = 'r6:catalog
        {--from=2017}
        {--to=2026}';

    protected $description =
        'Build Rainbow Six esports event catalog';

    public function handle(): int
    {
        $from = (int) $this->option('from');
        $to = (int) $this->option('to');

        $basePath = storage_path('app/r6-data/catalog');

        File::ensureDirectoryExists($basePath);

        for ($year = $from; $year <= $to; $year++) {
            $path = "{$basePath}/{$year}.json";

            if (! File::exists($path)) {
                File::put(
                    $path,
                    json_encode(
                        [],
                        JSON_PRETTY_PRINT
                        | JSON_UNESCAPED_SLASHES
                    )
                );
            }

            $this->info("Catalog ready: {$year}");
        }

        return self::SUCCESS;
    }
}