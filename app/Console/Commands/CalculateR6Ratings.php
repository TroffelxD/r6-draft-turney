<?php

namespace App\Console\Commands;

use App\Models\EventTeamPlayer;
use App\Services\R6Data\Rating\PlayerRatingCalculator;
use App\Services\R6Data\Rating\RoleRatingCalculator;
use App\Services\R6Data\Roles\PlayerRoleSyncService;
use Illuminate\Console\Command;
use Throwable;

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
            $slug = (string) $this->option('event');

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

        $this->newLine();

        $savedCount = 0;
        $failedCount = 0;

        foreach ($players as $eventPlayer) {
            try {
                $rating = $calculator->calculate(
                    $eventPlayer
                );

                if ($rating === null) {
                    $this->warn(
                        sprintf(
                            'Skipped %-20s - no overall rating calculated.',
                            $eventPlayer->player?->nickname
                                ?? 'Unknown'
                        )
                    );

                    continue;
                }

                $roleRatings = $roleCalculator
                    ->calculate(
                        $eventPlayer
                    );

                /*
                 * Ratings explizit setzen.
                 *
                 * Damit umgehen wir keine Fillable-Regeln,
                 * sondern setzen die Attribute direkt auf
                 * dem Model und speichern anschließend mit save().
                 */
                $eventPlayer->overall_rating =
                    (int) $rating;

                $eventPlayer->entry_rating =
                    isset(
                        $roleRatings[
                            'entry_rating'
                        ]
                    )
                        ? (int) $roleRatings[
                            'entry_rating'
                        ]
                        : null;

                $eventPlayer->flex_rating =
                    isset(
                        $roleRatings[
                            'flex_rating'
                        ]
                    )
                        ? (int) $roleRatings[
                            'flex_rating'
                        ]
                        : null;

                $eventPlayer->support_rating =
                    isset(
                        $roleRatings[
                            'support_rating'
                        ]
                    )
                        ? (int) $roleRatings[
                            'support_rating'
                        ]
                        : null;

                $eventPlayer->igl_rating =
                    isset(
                        $roleRatings[
                            'igl_rating'
                        ]
                    )
                        ? (int) $roleRatings[
                            'igl_rating'
                        ]
                        : null;

                $eventPlayer->save();

                /*
                 * Neu aus der Datenbank laden.
                 * So prüfen wir, ob die Werte wirklich
                 * gespeichert wurden.
                 */
                $eventPlayer->refresh();

                if (
                    $eventPlayer->overall_rating === null
                ) {
                    $failedCount++;

                    $this->error(
                        sprintf(
                            'Rating save failed for %s (EventTeamPlayer #%d).',
                            $eventPlayer->player?->nickname
                                ?? 'Unknown',
                            $eventPlayer->id
                        )
                    );

                    continue;
                }

                /*
                 * Rollen nach erfolgreichem Rating-Save
                 * synchronisieren.
                 */
                $roleSync->sync(
                    $eventPlayer
                );

                /*
                 * Noch einmal refreshen, damit wir erkennen,
                 * falls der Role-Sync versehentlich Werte
                 * verändert.
                 */
                $eventPlayer->refresh();

                if (
                    $eventPlayer->overall_rating === null
                ) {
                    $failedCount++;

                    $this->error(
                        sprintf(
                            'Ratings were cleared after role sync for %s (EventTeamPlayer #%d).',
                            $eventPlayer->player?->nickname
                                ?? 'Unknown',
                            $eventPlayer->id
                        )
                    );

                    continue;
                }

                $savedCount++;

                $this->line(
                    sprintf(
                        '%-20s OVR %3s | ENT %3s | FLX %3s | SUP %3s | IGL %3s',
                        $eventPlayer->player?->nickname
                            ?? 'Unknown',

                        $eventPlayer->overall_rating
                            ?? '-',

                        $eventPlayer->entry_rating
                            ?? '-',

                        $eventPlayer->flex_rating
                            ?? '-',

                        $eventPlayer->support_rating
                            ?? '-',

                        $eventPlayer->igl_rating
                            ?? '-',
                    )
                );
            } catch (Throwable $exception) {
                $failedCount++;

                $this->error(
                    sprintf(
                        'Failed for EventTeamPlayer #%d (%s): %s',
                        $eventPlayer->id,
                        $eventPlayer->player?->nickname
                            ?? 'Unknown',
                        $exception->getMessage()
                    )
                );
            }
        }

        $this->newLine();

        $this->info(
            "Ratings saved: {$savedCount}"
        );

        if ($failedCount > 0) {
            $this->warn(
                "Ratings failed: {$failedCount}"
            );
        }

        $this->info(
            'Rating calculation finished.'
        );

        return $failedCount > 0
            ? self::FAILURE
            : self::SUCCESS;
    }
}