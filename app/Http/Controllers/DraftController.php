<?php

namespace App\Http\Controllers;

use App\Enums\DraftDifficulty;
use App\Models\DraftSession;
use App\Models\EventTeamPlayer;
use App\Services\Draft\DraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DraftController extends Controller
{
    public function start(
        Request $request,
        DraftService $draftService
    ): JsonResponse {
        $request->validate([
            'difficulty' => [
                'required',
                'in:easy,normal,hard,expert,legend',
            ],

            'min_year' => [
                'nullable',
                'integer',
                'min:2017',
                'max:2026',
            ],

            'max_year' => [
                'nullable',
                'integer',
                'min:2017',
                'max:2026',
            ],
        ]);

        $difficulty =
            DraftDifficulty::from(
                $request->difficulty
            );

        $session = $draftService->create(
            difficulty: $difficulty,

            minYear:
                $request->integer(
                    'min_year',
                    2017
                ),

            maxYear:
                $request->integer(
                    'max_year',
                    2026
                )
        );

        return response()->json(
            $session
        );
    }

    public function show(
        DraftSession $draftSession
    ): JsonResponse {
        return response()->json(
            $draftSession->load([
                'picks.player.player',
                'picks.player.eventTeam.team',
                'picks.player.eventTeam.event',

                'options' => function ($query) {
                    $query
                        ->where(
                            'is_active',
                            true
                        );
                },

                'options.eventTeam.team',
                'options.eventTeam.event',

                'options.eventTeam.players'
                    . '.player',
            ])
        );
    }

    public function pick(
        Request $request,
        DraftSession $draftSession,
        DraftService $draftService
    ): JsonResponse {
        $request->validate([
            'event_team_player_id' => [
                'required',
                'exists:event_team_players,id',
            ],

            'role' => [
                'required',
                'in:entry,flex,support,igl',
            ],
        ]);

        $eventPlayer =
            EventTeamPlayer::findOrFail(
                $request
                    ->event_team_player_id
            );

        $draftService->pick(
            session:
                $draftSession,

            eventPlayer:
                $eventPlayer,

            role:
                $request->role
        );

        return $this->show(
            $draftSession->fresh()
        );
    }

    public function reroll(
        DraftSession $draftSession,
        DraftService $draftService
    ): JsonResponse {
        $draftService->reroll(
            $draftSession
        );

        return $this->show(
            $draftSession->fresh()
        );
    }
}