<?php

namespace App\Services\Draft;

use App\Enums\DraftDifficulty;
use App\Models\DraftOption;
use App\Models\DraftPick;
use App\Models\DraftSession;
use App\Models\EventTeam;
use App\Models\EventTeamPlayer;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DraftService
{
    public function create(
        DraftDifficulty $difficulty,
        int $minYear = 2017,
        int $maxYear = 2026
    ): DraftSession {
        return DB::transaction(
            function () use (
                $difficulty,
                $minYear,
                $maxYear
            ): DraftSession {
                if ($minYear > $maxYear) {
                    throw new RuntimeException(
                        'Minimum year cannot be greater than maximum year.'
                    );
                }

                $session = DraftSession::create([
                    'difficulty' =>
                        $difficulty->value,

                    'status' =>
                        'active',

                    'current_round' =>
                        1,

                    'rerolls_left' =>
                        $difficulty->rerolls(),

                    'max_players' =>
                        5,

                    'include_t2' =>
                        $difficulty->includesTier2(),

                    'min_year' =>
                        $minYear,

                    'max_year' =>
                        $maxYear,
                ]);

                $this->generateOption($session);

                return $session->fresh([
                    'options.eventTeam.team',
                    'options.eventTeam.event',
                    'options.eventTeam.players.player',
                ]);
            }
        );
    }

    public function generateOption(
        DraftSession $session
    ): DraftOption {
        $query = EventTeam::query()
            ->whereHas(
                'event',
                function ($query) use ($session) {
                    $query
                        ->whereBetween(
                            'year',
                            [
                                $session->min_year,
                                $session->max_year,
                            ]
                        )
                        ->where(
                            'draft_eligible',
                            true
                        );

                    if (!$session->include_t2) {
                        $query->where(
                            'competitive_level',
                            1
                        );
                    }
                }
            )
            ->whereHas(
                'players',
                function ($query) {
                    $query
                        ->where(
                            'status',
                            'starter'
                        )
                        ->whereNotNull(
                            'overall_rating'
                        );
                },
                '>=',
                5
            );

        /*
         * Bereits verwendete historische Teams
         * nicht erneut anbieten.
         */
        $usedEventTeamIds = DraftOption::query()
            ->where(
                'draft_session_id',
                $session->id
            )
            ->pluck(
                'event_team_id'
            );

        if ($usedEventTeamIds->isNotEmpty()) {
            $query->whereNotIn(
                'id',
                $usedEventTeamIds->all()
            );
        }

        /** @var EventTeam|null $eventTeam */
        $eventTeam = $query
            ->inRandomOrder()
            ->first();

        if ($eventTeam === null) {
            throw new RuntimeException(
                'No eligible historical team found.'
            );
        }

        /*
         * Vorherige Option deaktivieren.
         */
        DraftOption::query()
            ->where(
                'draft_session_id',
                $session->id
            )
            ->where(
                'is_active',
                true
            )
            ->update([
                'is_active' => false,
            ]);

        return DraftOption::create([
            'draft_session_id' =>
                $session->id,

            'event_team_id' =>
                $eventTeam->id,

            'round' =>
                $session->current_round,

            'is_active' =>
                true,

            'was_rerolled' =>
                false,
        ]);
    }

    public function pick(
        DraftSession $session,
        EventTeamPlayer $eventPlayer,
        string $role
    ): DraftPick {
        if ($session->status !== 'active') {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }

        if (
            $session->picks()->count()
            >= $session->max_players
        ) {
            throw new RuntimeException(
                'Maximum number of players has already been drafted.'
            );
        }

        /** @var DraftOption|null $activeOption */
        $activeOption = DraftOption::query()
            ->where(
                'draft_session_id',
                $session->id
            )
            ->where(
                'is_active',
                true
            )
            ->first();

        if ($activeOption === null) {
            throw new RuntimeException(
                'No active draft option exists.'
            );
        }

        if (
            $eventPlayer->event_team_id
            !== $activeOption->event_team_id
        ) {
            throw new RuntimeException(
                'Player is not part of the current draft option.'
            );
        }

        if (
            $eventPlayer->status
            !== 'starter'
        ) {
            throw new RuntimeException(
                'Only starters can currently be drafted.'
            );
        }

        if (
            $eventPlayer->overall_rating
            === null
        ) {
            throw new RuntimeException(
                'Player has no simulator rating.'
            );
        }

        /*
         * Spieler-Version nicht doppelt draften.
         */
        $alreadyDrafted = DraftPick::query()
            ->where(
                'draft_session_id',
                $session->id
            )
            ->where(
                'event_team_player_id',
                $eventPlayer->id
            )
            ->exists();

        if ($alreadyDrafted) {
            throw new RuntimeException(
                'This player version has already been drafted.'
            );
        }

        $this->validateRole(
            $session,
            $role
        );

        return DB::transaction(
            function () use (
                $session,
                $eventPlayer,
                $role,
                $activeOption
            ): DraftPick {
                $pickNumber =
                    $session->picks()->count() + 1;

                $pick = DraftPick::create([
                    'draft_session_id' =>
                        $session->id,

                    'event_team_player_id' =>
                        $eventPlayer->id,

                    'assigned_role' =>
                        $role,

                    'pick_number' =>
                        $pickNumber,

                    'rating_snapshot' =>
                        $eventPlayer->overall_rating,
                ]);

                $activeOption->update([
                    'is_active' => false,
                ]);

                $nextRound =
                    $session->current_round + 1;

                if (
                    $pickNumber
                    >= $session->max_players
                ) {
                    $session->update([
                        'current_round' =>
                            $session->max_players,

                        'status' =>
                            'completed',
                    ]);
                } else {
                    $session->update([
                        'current_round' =>
                            $nextRound,
                    ]);

                    $this->generateOption(
                        $session->fresh()
                    );
                }

                return $pick;
            }
        );
    }

    public function reroll(
        DraftSession $session
    ): DraftOption {
        if ($session->status !== 'active') {
            throw new RuntimeException(
                'Draft is not active.'
            );
        }

        if ($session->rerolls_left <= 0) {
            throw new RuntimeException(
                'No rerolls remaining.'
            );
        }

        /** @var DraftOption|null $current */
        $current = DraftOption::query()
            ->where(
                'draft_session_id',
                $session->id
            )
            ->where(
                'is_active',
                true
            )
            ->first();

        if ($current === null) {
            throw new RuntimeException(
                'No active draft option exists.'
            );
        }

        return DB::transaction(
            function () use (
                $session,
                $current
            ): DraftOption {
                /*
                 * Genau hier lag dein Intelephense-Fehler.
                 * $current ist jetzt eindeutig ein DraftOption.
                 */
                $current->update([
                    'is_active' => false,
                    'was_rerolled' => true,
                ]);

                $session->decrement(
                    'rerolls_left'
                );

                $session->refresh();

                return $this->generateOption(
                    $session
                );
            }
        );
    }

    private function validateRole(
        DraftSession $session,
        string $role
    ): void {
        $allowedRoles = [
            'entry',
            'flex',
            'support',
            'igl',
        ];

        if (
            !in_array(
                $role,
                $allowedRoles,
                true
            )
        ) {
            throw new RuntimeException(
                'Invalid role.'
            );
        }

        /*
         * Aktuell maximal ein expliziter IGL-Slot.
         */
        if ($role === 'igl') {
            $iglAlreadyDrafted =
                DraftPick::query()
                    ->where(
                        'draft_session_id',
                        $session->id
                    )
                    ->where(
                        'assigned_role',
                        'igl'
                    )
                    ->exists();

            if ($iglAlreadyDrafted) {
                throw new RuntimeException(
                    'An IGL has already been drafted.'
                );
            }
        }
    }
}