<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventTeam;
use App\Models\ExternalIdentity;
use App\Services\R6Data\Matching\CoachMatcher;
use App\Services\R6Data\Roles\PlayerRoleSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class RefreshHistoricalRosters extends Command
{
    protected $signature = 'r6:refresh-rosters {year : 2025 or 2026}';

    protected $description = 'Apply roster metadata from the local normalized archive without replacing picks or ratings';

    public function handle(CoachMatcher $matcher, PlayerRoleSyncService $roles): int
    {
        $year = $this->argument('year');
        if (! in_array($year, ['2025', '2026'], true)) {
            return self::INVALID;
        }

        $paths = File::glob(storage_path("app/r6-data/normalized/{$year}/*.json"));
        if (! $paths) {
            $this->error('No normalized data found.');

            return self::FAILURE;
        }
        $ids = ExternalIdentity::where('source', 'json')->get()->groupBy('entity_type')
            ->map(fn ($group) => $group->pluck('entity_id', 'external_id'));

        DB::transaction(function () use ($paths, $ids, $matcher, $roles, $year) {
            foreach ($paths as $path) {
                $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
                $event = Event::where('year', $year)->where('slug', $data['event']['slug'])->sole();
                $event->update(array_intersect_key($data['event'], array_flip(['start_date', 'end_date'])));
                foreach ($data['teams'] as $team) {
                    $roster = EventTeam::where('event_id', $event->id)
                        ->where('team_id', $ids['team'][$team['external_team_id']])->sole();
                    if (! empty($team['logo_url'])) {
                        $roster->update(['logo_url' => $team['logo_url']]);
                    }
                    $players = $roster->players()->get()->keyBy('player_id');
                    foreach ($team['players'] as $row) {
                        $member = $players->get($ids['player'][$row['external_id']]);
                        if (! $member) {
                            throw new RuntimeException("Roster mismatch for {$event->slug} / {$team['team']}");
                        }
                        $fields = array_intersect_key($row, array_flip(['portrait_url', 'draft_role', 'role_source',
                            'role_source_url', 'primary_role', 'secondary_role', 'is_igl']));
                        if ($member->primary_role && ! $member->role_source) {
                            $fields = array_intersect_key($fields, array_flip(['portrait_url', 'draft_role']));
                        }
                        if (! empty($row['lineup_override']) && in_array($row['status'], ['starter', 'substitute'], true)) {
                            $fields['status'] = $row['status'];
                        }
                        $member->update(array_filter($fields, fn ($value) => $value !== null));
                        $roles->sync($member);
                    }
                    foreach ($team['coaches'] ?? [] as $row) {
                        $coach = $matcher->findOrCreate($row['nickname'], 'json', $row['external_id'] ?? null);
                        $roster->coaches()->updateOrCreate(
                            ['coach_id' => $coach->id, 'role' => $row['role'] ?? 'coach'],
                            array_filter(array_intersect_key($row, array_flip(['portrait_url', 'source_url', 'active_from', 'active_until'])))
                        );
                    }
                }
            }
        });
        $this->info(count($paths).' events processed.');

        return self::SUCCESS;
    }
}
