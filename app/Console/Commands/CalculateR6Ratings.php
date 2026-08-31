<?php

namespace App\Console\Commands;

use App\Models\EventTeamPlayer;
use App\Services\R6Data\Rating\PlayerRatingCalculator;
use Illuminate\Console\Command;
use App\Services\R6Data\Rating\RoleRatingCalculator;
use App\Services\R6Data\Roles\PlayerRoleSyncService;

class CalculateR6Ratings extends Command
{
    protected $signature = 'r6:ratings
        {--year=}
        {--event=}';

    protected $description =
        'Calculate simulator ratings for historical R6 players';

    public function handle(
        PlayerRatingCalculator $calculator,
        RoleRatingCalculator $roleCalculator,
        PlayerRoleSyncService $roleSync
    ): int {
        $query = EventTeamPlayer::query()
            ->with([
                'stats',
                'eventTeam.event',
                'player',
            ])
            ->whereHas('stats');

        if ($this->option('year')) {
            $year = (int) $this->option('year');

            $query->whereHas(
                'eventTeam.event',
                fn ($q) =>
                    $q->where('year', $year)
            );
        }

        if ($this->option('event')) {
            $slug = $this->option('event');

            $query->whereHas(
                'eventTeam.event',
                fn ($q) =>
                    $q->where('slug', $slug)
            );
        }

        $players = $query->get();

        $this->info(
            'Players with stats: '
            . $players->count()
        );

        foreach ($players as $eventPlayer) {

            $rating = $calculator->calculate(
                $eventPlayer
            );
            $roleRatings = $roleCalculator
                ->calculate($eventPlayer);

            if ($rating === null) {
                continue;
            }

            $eventPlayer->update([
                'overall_rating' => $rating,

                'entry_rating' =>
                    $roleRatings['entry_rating'],

                'flex_rating' =>
                    $roleRatings['flex_rating'],

                'support_rating' =>
                    $roleRatings['support_rating'],

                'igl_rating' =>
                    $roleRatings['igl_rating'],
            ]);

            $eventPlayer->refresh();

            $roleSync->sync(
                $eventPlayer
            );

            $this->line(
                sprintf(
                    '%-20s OVR %3d | ENT %3d | FLX %3d | SUP %3d | IGL %3d',
                    $eventPlayer->player->nickname,
                    $rating,
                    $roleRatings['entry_rating'],
                    $roleRatings['flex_rating'],
                    $roleRatings['support_rating'],
                    $roleRatings['igl_rating'],
                )
            );
        }

        $this->newLine();

        $this->info(
            'Rating calculation finished.'
        );

        return self::SUCCESS;
    }
}