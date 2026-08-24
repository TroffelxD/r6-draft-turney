<?php

namespace App\Console\Commands;

use App\Models\EventTeamPlayer;
use App\Services\R6Data\Rating\PlayerRatingCalculator;
use Illuminate\Console\Command;

class CalculateR6Ratings extends Command
{
    protected $signature = 'r6:ratings
        {--year=}
        {--event=}';

    protected $description =
        'Calculate simulator ratings for historical R6 players';

    public function handle(
        PlayerRatingCalculator $calculator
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

            if ($rating === null) {
                continue;
            }

            $eventPlayer->update([
                'overall_rating' => $rating,
            ]);

            $this->line(
                sprintf(
                    '%s | %s | %d',
                    $eventPlayer->player->nickname,
                    $eventPlayer->eventTeam->event->name,
                    $rating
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