<?php

namespace App\Console\Commands;

use App\Services\R6Data\Collection\Liquipedia2025Collector;
use App\Services\R6Data\Collection\SiegeCompetitionCollector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class BuildR62025FullDataset extends Command
{
    protected $signature = 'r6:build-2025-full
        {--overwrite : Replace existing 2025 normalized JSON files}
        {--stats : Enrich known events with SiegeGG player stats}';

    protected $description =
        'Build 2025 S/A/B-tier R6 JSONs with all documented teams and rosters';

    public function handle(
        Liquipedia2025Collector $liquipedia,
        SiegeCompetitionCollector $siege
    ): int {
        $config = config('r6_full_2025');
        $aliasesPath = storage_path(
            'app/r6-data/manifests/2025_slug_aliases.json'
        );

        $aliases = File::exists($aliasesPath)
            ? json_decode(File::get($aliasesPath), true)
            : [];

        $target = storage_path(
            'app/r6-data/normalized/2025'
        );

        File::ensureDirectoryExists($target);

        $events = $liquipedia->discoverEvents(
            $config['statistics_url'],
            $config['tiers']
        );

        $this->info(
            'Discovered ' . count($events) . ' S/A/B-tier events for 2025.'
        );

        $built = 0;
        $teamRows = 0;
        $playerRows = 0;
        $statsRows = 0;

        foreach ($events as $discovered) {
            $name = $discovered['name'];
            $slug = $aliases[$name]
                ?? Str::slug($name);

            $path = $target . DIRECTORY_SEPARATOR . $slug . '.json';

            if (
                File::exists($path)
                && !$this->option('overwrite')
            ) {
                $this->line("SKIP {$name}");
                continue;
            }

            $this->info("Collecting {$name}");

            try {
                $data = $liquipedia->collectEvent(
                    $discovered['url']
                );
            } catch (\Throwable $e) {
                $this->error('  ' . $e->getMessage());
                continue;
            }

            $teams = $data['teams'];

            foreach ($teams as &$team) {
                $team['region'] ??= null;
            }
            unset($team);

            $event = [
                'external_id' => 'liquipedia-' . $slug,
                'name' => $name,
                'slug' => $slug,
                'year' => 2025,
                'start_date' => $data['event']['start_date'],
                'end_date' => $data['event']['end_date'],
                'type' => $this->eventType(
                    $name,
                    $discovered['tier']
                ),
                'tier' => $this->tierLetter(
                    $discovered['tier']
                ),
                'international' => $this->international($name),
                'competitive_level' =>
                    $discovered['tier'] === 'B-Tier' ? 2 : 1,
                'region' => $this->region($name),
                'source_name' => 'liquipedia',
                'source_url' => $discovered['url'],
            ];

            $playerStats = [];

            if (
                $this->option('stats')
                && isset($config['siegegg'][$slug])
            ) {
                try {
                    $enriched = $siege->collect(
                        $config['siegegg'][$slug]
                    );

                    if (!empty($enriched['player_stats'])) {
                        $playerStats = $enriched['player_stats'];
                    }

                    /*
                     * Prefer SiegeGG roster when it has a clear five-player
                     * roster for a matching team.
                     */
                    foreach ($teams as &$team) {
                        $teamName = $team['team'];

                        if (
                            isset($enriched['rosters'][$teamName])
                            && count($enriched['rosters'][$teamName]) >= 5
                        ) {
                            $team['players'] = array_map(
                                static fn (string $nickname) => [
                                    'nickname' => $nickname,
                                    'status' => 'starter',
                                    'primary_role' => null,
                                    'secondary_role' => null,
                                    'is_igl' => false,
                                ],
                                array_slice(
                                    $enriched['rosters'][$teamName],
                                    0,
                                    5
                                )
                            );
                        }
                    }
                    unset($team);
                } catch (\Throwable $e) {
                    $this->warn(
                        "  Stats unavailable: {$e->getMessage()}"
                    );
                }
            }

            $json = [
                'event' => $event,
                'teams' => array_values($teams),
                'player_stats' => array_values($playerStats),
                'collection_meta' => [
                    'all_documented_participants_requested' => true,
                    'team_count' => count($teams),
                    'starter_count' => array_sum(array_map(
                        fn ($team) => count($team['players'] ?? []),
                        $teams
                    )),
                    'stats_count' => count($playerStats),
                    'collected_at' => now()->toIso8601String(),
                ],
            ];

            File::put(
                $path,
                json_encode(
                    $json,
                    JSON_PRETTY_PRINT |
                    JSON_UNESCAPED_UNICODE |
                    JSON_UNESCAPED_SLASHES
                )
            );

            $built++;
            $teamRows += count($teams);
            $playerRows += $json['collection_meta']['starter_count'];
            $statsRows += count($playerStats);

            $this->line(
                sprintf(
                    '  %d teams / %d starters / %d stat rows',
                    count($teams),
                    $json['collection_meta']['starter_count'],
                    count($playerStats)
                )
            );
        }

        $this->newLine();
        $this->info("Built events: {$built}");
        $this->info("Team snapshots: {$teamRows}");
        $this->info("Starter rows: {$playerRows}");
        $this->info("Player stat rows: {$statsRows}");

        return self::SUCCESS;
    }

    private function tierLetter(string $tier): string
    {
        return match ($tier) {
            'S-Tier' => 'S',
            'A-Tier' => 'A',
            default => 'B',
        };
    }

    private function eventType(string $name, string $tier): string
    {
        $n = strtolower($name);

        return match (true) {
            str_contains($n, 'six invitational') => 'invitational',
            str_contains($n, 'major') => 'major',
            str_contains($n, 'esports world cup') => 'ewc',
            str_contains($n, 'regional finals') => 'regional_final',
            str_contains($n, 'challenger series') => 'challenger_series',
            str_contains($n, 'stage 1') ||
            str_contains($n, 'stage 2') => 'regional_stage',
            default => $tier === 'B-Tier'
                ? 'regional_t2'
                : 'other',
        };
    }

    private function international(string $name): bool
    {
        $n = strtolower($name);

        return
            str_contains($n, 'six invitational')
            || str_contains($n, 'esports world cup')
            || str_contains($n, 'major munich')
            || str_contains($n, 're:l0:ad');
    }

    private function region(string $name): ?string
    {
        $n = strtolower($name);

        return match (true) {
            str_contains($n, 'europe mena') => 'EML',
            str_contains($n, 'north america') => 'NAL',
            str_contains($n, 'south america') => 'SAL',
            str_contains($n, 'apac north') => 'APAC_NORTH',
            str_contains($n, 'oceania') => 'OCEANIA',
            str_contains($n, 'asia') &&
            str_contains($n, 'pacific') => 'ASIA',
            str_contains($n, 'saudi') => 'MENA',
            str_contains($n, 'gvc') => 'CHINA',
            default => null,
        };
    }
}
