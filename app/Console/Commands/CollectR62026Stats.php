<?php

namespace App\Console\Commands;

use App\Services\R6Data\Collection\SiegeCompetitionCollector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CollectR62026Stats extends Command
{
    protected $signature = 'r6:collect-2026
        {--overwrite : Overwrite roster players with SiegeGG roster data}';

    protected $description =
        'Enrich normalized 2026 R6 JSON files with SiegeGG rosters and player stats';

    public function handle(
        SiegeCompetitionCollector $collector
    ): int {
        $sources = config('r6_sources.events', []);

        $base = storage_path('app/r6-data/normalized/2026');

        if (!File::isDirectory($base)) {
            $this->error("Missing directory: {$base}");

            return self::FAILURE;
        }

        foreach ($sources as $slug => $url) {
            $path = $base . DIRECTORY_SEPARATOR . $slug . '.json';

            if (!File::exists($path)) {
                $this->warn("SKIP {$slug}: JSON file not found.");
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

            $rosters = $collected['rosters'];
            $stats = $collected['player_stats'];

            if ($this->option('overwrite')) {
                foreach ($json['teams'] as &$team) {
                    $name = $team['team'];

                    if (!isset($rosters[$name])) {
                        continue;
                    }

                    $team['players'] = array_map(
                        fn (string $nickname) => [
                            'nickname' => $nickname,
                            'status' => 'starter',
                            'primary_role' => null,
                            'secondary_role' => null,
                            'is_igl' => false,
                        ],
                        array_slice($rosters[$name], 0, 5)
                    );
                }
                unset($team);
            } else {
                /*
                 * Fill only empty player arrays by default.
                 */
                foreach ($json['teams'] as &$team) {
                    if (!empty($team['players'])) {
                        continue;
                    }

                    $name = $team['team'];

                    if (!isset($rosters[$name])) {
                        continue;
                    }

                    $team['players'] = array_map(
                        fn (string $nickname) => [
                            'nickname' => $nickname,
                            'status' => 'starter',
                            'primary_role' => null,
                            'secondary_role' => null,
                            'is_igl' => false,
                        ],
                        array_slice($rosters[$name], 0, 5)
                    );
                }
                unset($team);
            }

            $json['player_stats'] = $stats;
            $json['stats_meta'] = [
                'source' => 'siegegg',
                'source_url' => $url,
                'collected_at' => now()->toIso8601String(),
                'players_found' => count($stats),
                'roster_teams_found' => count(
                    array_filter(
                        $rosters,
                        fn ($r) => count($r) >= 5
                    )
                ),
            ];

            File::put(
                $path,
                json_encode(
                    $json,
                    JSON_PRETTY_PRINT
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                )
            );

            $this->line(
                sprintf(
                    '  %d player stats / %d roster teams',
                    count($stats),
                    count($rosters)
                )
            );
        }

        $this->newLine();
        $this->info('2026 enrichment finished.');

        return self::SUCCESS;
    }
}
