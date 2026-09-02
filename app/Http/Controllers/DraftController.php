<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use App\Models\DraftSlot;
use App\Models\EventTeam;
use App\Models\EventTeamPlayer;
use App\Services\Draft\DraftOfferService;
use App\Services\Draft\DraftPickService;
use App\Services\Draft\DraftService;
use App\Services\Draft\RerollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DraftController extends Controller
{
    /**
     * Neuen Draft erstellen.
     */
    public function store(
        Request $request,
        DraftService $draftService
    ): JsonResponse {
        $validated = $request->validate([
            'difficulty' => [
                'required',
                'string',
                'in:easy,normal,hard,expert,legend',
            ],
        ]);

        $draft = $draftService->create(
            $validated['difficulty']
        );

        return response()->json([
            'message' => 'Draft created.',

            'draft' => $this->draftData(
                $draft
            ),
        ], 201);
    }

    /**
     * Aktuellen Draft-Zustand anzeigen.
     */
    public function show(
        Draft $draft
    ): JsonResponse {
        $draft->load([
            'picks.eventTeamPlayer.player',
            'picks.eventTeamPlayer.eventTeam.team',
            'picks.eventTeamPlayer.eventTeam.event',
            'picks.draftSlot.requiredRole',

            'offers.eventTeam.team',
            'offers.eventTeam.event',
        ]);

        return response()->json([
            'draft' => $this->draftData(
                $draft
            ),

            'picks' => $draft
                ->picks
                ->sortBy('pick_number')
                ->values()
                ->map(
                    fn ($pick) => [
                        'id' => $pick->id,

                        'pick_number' =>
                            $pick->pick_number,

                        'pick_type' =>
                            $pick->pick_type,

                        'slot' =>
                            $pick->draftSlot?->slug,

                        'role' =>
                            $pick
                                ->draftSlot
                                ?->requiredRole
                                ?->slug,

                        'player' =>
                            $pick
                                ->eventTeamPlayer
                                ?->player
                                ?->nickname,

                        'team' =>
                            $pick
                                ->eventTeamPlayer
                                ?->eventTeam
                                ?->team
                                ?->name,

                        'event' =>
                            $pick
                                ->eventTeamPlayer
                                ?->eventTeam
                                ?->event
                                ?->name,
                    ]
                ),
        ]);
    }

    /**
     * Aktuelles Draft-Angebot abrufen.
     *
     * Falls noch kein Offer für die Runde existiert,
     * erstellt DraftOfferService automatisch eins.
     */
    public function offer(
        Draft $draft,
        DraftOfferService $offerService
    ): JsonResponse {
        $this->ensurePlayerDraftActive(
            $draft
        );

        try {
            $offer = $offerService->current(
                $draft
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 404);
        }

        $offer->loadMissing([
            'eventTeam.team',
            'eventTeam.event',
            'eventTeam.players.player',
            'eventTeam.players.roles.role',
            'eventTeam.coaches.coach',
        ]);

        return response()->json([
            'draft' => $this->draftData(
                $draft
            ),

            'offer' => $this->offerData(
                $offer
            ),
        ]);
    }

    /**
     * Spieler aus dem aktuellen Angebot draften.
     */
    public function pick(
        Request $request,
        Draft $draft,
        DraftPickService $pickService
    ): JsonResponse {
        $this->ensurePlayerDraftActive(
            $draft
        );

        $validated = $request->validate([
            'event_team_player_id' => [
                'required',
                'integer',
                'exists:event_team_players,id',
            ],

            'draft_slot_id' => [
                'required',
                'integer',
                'exists:draft_slots,id',
            ],
        ]);

        $player = EventTeamPlayer::query()
            ->with([
                'player',
                'roles.role',
                'eventTeam.team',
                'eventTeam.event',
            ])
            ->findOrFail(
                $validated[
                    'event_team_player_id'
                ]
            );

        $slot = DraftSlot::query()
            ->with(
                'requiredRole'
            )
            ->findOrFail(
                $validated[
                    'draft_slot_id'
                ]
            );

        try {
            $pick = $pickService->pickPlayer(
                $draft,
                $player,
                $slot
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 422);
        }

        $pick->loadMissing([
            'eventTeamPlayer.player',
            'eventTeamPlayer.eventTeam.team',
            'eventTeamPlayer.eventTeam.event',
            'draftSlot.requiredRole',
        ]);

        return response()->json([
            'message' =>
                'Player drafted.',

            'pick' => [
                'id' =>
                    $pick->id,

                'pick_number' =>
                    $pick->pick_number,

                'slot' =>
                    $pick
                        ->draftSlot
                        ?->slug,

                'role' =>
                    $pick
                        ->draftSlot
                        ?->requiredRole
                        ?->slug,

                'player' =>
                    $pick
                        ->eventTeamPlayer
                        ?->player
                        ?->nickname,

                'team' =>
                    $pick
                        ->eventTeamPlayer
                        ?->eventTeam
                        ?->team
                        ?->name,

                'event' =>
                    $pick
                        ->eventTeamPlayer
                        ?->eventTeam
                        ?->event
                        ?->name,
            ],

            'draft' => $this->draftData(
                $draft->fresh()
            ),
        ]);
    }

    /**
     * Aktuelles Angebot rerollen.
     */
    public function reroll(
        Draft $draft,
        RerollService $rerollService,
        DraftOfferService $offerService
    ): JsonResponse {
        $this->ensurePlayerDraftActive(
            $draft
        );

        try {
            $rerollService->reroll(
                $draft
            );

            $draft = $draft->fresh();

            $newOffer = $offerService->current(
                $draft
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 422);
        }

        $newOffer->loadMissing([
            'eventTeam.team',
            'eventTeam.event',
            'eventTeam.players.player',
            'eventTeam.players.roles.role',
            'eventTeam.coaches.coach',
        ]);

        return response()->json([
            'message' =>
                'Reroll used.',

            'draft' => $this->draftData(
                $draft
            ),

            'offer' => $this->offerData(
                $newOffer
            ),
        ]);
    }

    /**
     * Grunddaten des Drafts für API-Responses.
     */
    private function draftData(
        Draft $draft
    ): array {
        $playerPickCount = $draft
            ->picks()
            ->where(
                'pick_type',
                'player'
            )
            ->count();

        return [
            'id' =>
                $draft->id,

            'status' =>
                $draft->status,

            'difficulty' =>
                $draft->difficulty,

            'round' =>
                $draft->current_round,

            'players_drafted' =>
                $playerPickCount,

            'players_remaining' =>
                max(
                    0,
                    5 - $playerPickCount
                ),

            'max_rerolls' =>
                $draft->max_rerolls,

            'rerolls_used' =>
                $draft->rerolls_used,

            'rerolls_remaining' =>
                max(
                    0,
                    $draft->max_rerolls
                    - $draft->rerolls_used
                ),

            'include_t2' =>
                $draft->include_t2,
        ];
    }

    /**
     * Offer für Frontend/API formatieren.
     */
    private function offerData(
        $offer
    ): array {
        $eventTeam =
            $offer->eventTeam;

        return [
            'id' =>
                $offer->id,

            'round' =>
                $offer->round,

            'event_team_id' =>
                $eventTeam->id,

            'team' => [
                'id' =>
                    $eventTeam
                        ->team
                        ->id,

                'name' =>
                    $eventTeam
                        ->team
                        ->name,
            ],

            'event' => [
                'id' =>
                    $eventTeam
                        ->event
                        ->id,

                'name' =>
                    $eventTeam
                        ->event
                        ->name,

                'slug' =>
                    $eventTeam
                        ->event
                        ->slug,

                'year' =>
                    $eventTeam
                        ->event
                        ->year,

                'type' =>
                    $eventTeam
                        ->event
                        ->type,

                'competitive_level' =>
                    $eventTeam
                        ->event
                        ->competitive_level,
            ],

            'team_rating' =>
                $eventTeam
                    ->overall_rating,

            'players' =>
                $eventTeam
                    ->players
                    ->where(
                        'status',
                        'starter'
                    )
                    ->values()
                    ->map(
                        fn ($player) => [
                            'event_team_player_id' =>
                                $player->id,

                            'player_id' =>
                                $player->player->id,

                            'nickname' =>
                                $player
                                    ->player
                                    ->nickname,

                            'status' =>
                                $player->status,

                            'overall_rating' =>
                                $player
                                    ->overall_rating,

                            'ratings' => [
                                'entry' =>
                                    $player
                                        ->entry_rating,

                                'flex' =>
                                    $player
                                        ->flex_rating,

                                'support' =>
                                    $player
                                        ->support_rating,

                                'igl' =>
                                    $player
                                        ->igl_rating,
                            ],

                            'historical_role' => [
                                'primary' =>
                                    $player
                                        ->primary_role,

                                'secondary' =>
                                    $player
                                        ->secondary_role,

                                'is_igl' =>
                                    (bool)
                                    $player
                                        ->is_igl,
                            ],

                            'eligible_roles' =>
                                $player
                                    ->roles
                                    ->where(
                                        'is_eligible',
                                        true
                                    )
                                    ->map(
                                        fn ($playerRole) => [
                                            'id' =>
                                                $playerRole
                                                    ->role
                                                    ->id,

                                            'slug' =>
                                                $playerRole
                                                    ->role
                                                    ->slug,

                                            'name' =>
                                                $playerRole
                                                    ->role
                                                    ->name,

                                            'rating' =>
                                                $playerRole
                                                    ->rating,

                                            'primary' =>
                                                $playerRole
                                                    ->is_primary,

                                            'secondary' =>
                                                $playerRole
                                                    ->is_secondary,

                                            'confidence' =>
                                                $playerRole
                                                    ->confidence,
                                        ]
                                    )
                                    ->values(),
                        ]
                    ),
        ];
    }

    /**
     * Prüfen, ob der normale 5-Spieler-Draft
     * noch aktiv ist.
     */
    private function ensurePlayerDraftActive(
        Draft $draft
    ): void {
        abort_if(
            $draft->status !== 'active',
            422,
            'Player draft is not active.'
        );
    }
}