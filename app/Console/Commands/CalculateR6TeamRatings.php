<?php

namespace App\Console\Commands;

use App\Models\EventTeam;
use App\Services\R6Data\Rating\TeamRatingCalculator;
use Illuminate\Console\Command;
use Throwable;

class CalculateR6TeamRatings extends Command
{
    protected $signature = 'r6:team-ratings
        {--year=}
        {--event=}';

    protected $description =
        'Calculate simulator ratings for historical R6 teams';

    public function handle(
        TeamRatingCalculator $calculator
    ): int {
        $query = EventTeam::query()
            ->with([
                'team',
                'event',
                'players',
            ]);

        if ($this->option('year')) {
            $year = (int) $this->option(
                'year'
            );

            $query->whereHas(
                'event',
                fn ($q) =>
                    $q->where(
                        'year',
                        $year
                    )
            );
        }

        if ($this->option('event')) {
            $slug = (string) $this->option(
                'event'
            );

            $query->whereHas(
                'event',
                fn ($q) =>
                    $q->where(
                        'slug',
                        $slug
                    )
            );
        }

        $eventTeams = $query->get();

        $this->info(
            'Event teams found: '
            . $eventTeams->count()
        );

        $this->newLine();

        $saved = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($eventTeams as $eventTeam) {
            try {
                $rating = $calculator->calculate(
                    $eventTeam
                );

                if ($rating === null) {
                    $skipped++;

                    $this->warn(
                        sprintf(
                            'SKIP %-25s | %-35s | not enough rated starters',
                            $eventTeam
                                ->team
                                ?->name
                                ?? 'Unknown',

                            $eventTeam
                                ->event
                                ?->name
                                ?? 'Unknown'
                        )
                    );

                    continue;
                }

                $eventTeam->overall_rating =
                    $rating;

                $eventTeam->save();
                $eventTeam->refresh();

                if (
                    $eventTeam->overall_rating
                    === null
                ) {
                    $failed++;

                    $this->error(
                        sprintf(
                            'SAVE FAILED: EventTeam #%d',
                            $eventTeam->id
                        )
                    );

                    continue;
                }

                $saved++;

                $this->line(
                    sprintf(
                        '%-25s | %-35s | OVR %3d',
                        $eventTeam
                            ->team
                            ?->name
                            ?? 'Unknown',

                        $eventTeam
                            ->event
                            ?->name
                            ?? 'Unknown',

                        $eventTeam
                            ->overall_rating
                    )
                );
            } catch (Throwable $exception) {
                $failed++;

                $this->error(
                    sprintf(
                        'FAILED EventTeam #%d: %s',
                        $eventTeam->id,
                        $exception->getMessage()
                    )
                );
            }
        }

        $this->newLine();

        $this->info(
            "Ratings saved: {$saved}"
        );

        $this->info(
            "Skipped: {$skipped}"
        );

        if ($failed > 0) {
            $this->warn(
                "Failed: {$failed}"
            );
        }

        $this->info(
            'Team rating calculation finished.'
        );

        return $failed > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}