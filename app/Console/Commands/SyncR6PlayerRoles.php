<?php

namespace App\Console\Commands;

use App\Models\EventTeamPlayer;
use App\Services\R6Data\Roles\PlayerRoleSyncService;
use Illuminate\Console\Command;

class SyncR6PlayerRoles extends Command
{
    protected $signature = 'r6:sync-roles
        {--year=}
        {--event=}';

    protected $description =
        'Synchronize historical player role eligibility';

    public function handle(
        PlayerRoleSyncService $service
    ): int {
        $query = EventTeamPlayer::query()
            ->with([
                'eventTeam.event',
                'player',
            ]);

        if ($this->option('year')) {

            $year = (int)
                $this->option('year');

            $query->whereHas(
                'eventTeam.event',
                fn ($q) =>
                    $q->where(
                        'year',
                        $year
                    )
            );
        }

        if ($this->option('event')) {

            $slug =
                $this->option('event');

            $query->whereHas(
                'eventTeam.event',
                fn ($q) =>
                    $q->where(
                        'slug',
                        $slug
                    )
            );
        }

        $players = $query->get();

        $this->info(
            'Players: '
            . $players->count()
        );

        foreach ($players as $player) {

            $service->sync(
                $player
            );

            $this->line(
                $player->player->nickname
            );
        }

        $this->newLine();

        $this->info(
            'Role synchronization finished.'
        );

        return self::SUCCESS;
    }
}