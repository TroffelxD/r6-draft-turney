<?php

namespace App\Console\Commands;

use App\Services\R6Data\Collection\SiegeCompetitionCollector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CollectR62025Stats extends Command
{
    protected $signature = 'r6:collect-2025
        {--overwrite : Replace existing players arrays when a verified roster is found}';

    protected $description =
        'Enrich normalized 2025 R6 event JSON files with verified competition rosters and player stats';

    public function handle(
        SiegeCompetitionCollector $collector
    ): int {
        $sources = config('r6_sources_2025.events', []);
        $base = storage_path('app/r6-data/normalized/2025');

        if (!File::isDirectory($base)) {
            $this->error("Missing directory: {$base}");
            return self::FAILURE;
        }

        $totalStats = 0;
        $totalRosters = 0;

        foreach ($sources as $slug => $url) {
            $path = $base . DIRECTORY_SEPARATOR . $slug . '.json';

            if (!File::exists($path)) {
                $this->warn("SKIP {$slug}: normalized JSON not found.");
                continue;
            }

            $this->info("Collecting {$slug}");

            try {
                $collected = $collector->collect($url);
            } catch (\Throwable $e) {
                $this->error("  {$e->getMessage()}");
                continue;
            }

            $json = json_decode(
                File::get($path),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $rosters = $collected['rosters'] ?? [];
            $stats = $collected['player_stats'] ?? [];

            foreach ($json['teams'] as &$team) {
                $name = $team['team'] ?? null;

                if (!$name || !isset($rosters[$name])) {
                    continue;
                }

                if ($this->option('overwrite') || empty($team['players'])) {
                    $team['players'] = array_map(
                        static fn (string $nickname) => [
                            'nickname' => $nickname,
                            'status' => 'starter',
                            'primary_role' => null,
                            'secondary_role' => null,
                            'is_igl' => false,
                        ],
                        array_slice(array_values(array_unique($rosters[$name])), 0, 5)
                    );
                }
            }
            unset($team);

            $json['player_stats'] = $stats;
            $json['stats_meta'] = [
                'source' => 'siegegg',
                'source_url' => $url,
                'collected_at' => now()->toIso8601String(),
                'players_found' => count($stats),
                'roster_teams_found' => count(
                    array_filter($rosters, fn ($r) => count($r) >= 5)
                ),
            ];

            File::put(
                $path,
                json_encode(
                    $json,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_SLASHES |
                    JSON_UNESCAPED_UNICODE
                )
            );

            $totalStats += count($stats);
            $totalRosters += count($rosters);

            $this->line(
                sprintf(
                    '  %d player stats / %d roster teams',
                    count($stats),
                    count($rosters)
                )
            );
        }

        $this->newLine();
        $this->info("2025 enrichment finished.");
        $this->info("Player stat rows found: {$totalStats}");
        $this->info("Roster blocks found: {$totalRosters}");

        return self::SUCCESS;
    }
}
