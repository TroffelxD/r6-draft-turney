<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use App\Models\DraftSlot;
use App\Models\EventTeam;
use App\Models\EventTeamPlayer;
use App\Services\Draft\DraftPickService;
use App\Services\Draft\DraftPoolService;
use App\Services\Draft\DraftService;
use App\Services\Draft\DraftOfferService;
use App\Services\Draft\RerollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DraftController extends Controller
{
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

    public function show(
        Draft $draft
    ): JsonResponse {
        $draft->load([
            'picks.eventTeamPlayer.player',
            'picks.eventTeamPlayer.eventTeam.team',
            'picks.eventTeamPlayer.eventTeam.event',
            'picks.draftSlot.requiredRole',
        ]);

        return response()->json([
            'draft' => $this->draftData($draft),

            'picks' => $draft->picks->map(
                fn ($pick) => [
                    'id' => $pick->id,

                    'type' => $pick->pick_type,

                    'pick_number' => $pick->pick_number,

                    'slot' => $pick->draftSlot?->slug,

                    'player' => $pick
                        ->eventTeamPlayer
                        ?->player
                        ?->nickname,

                    'team' => $pick
                        ->eventTeamPlayer
                        ?->eventTeam
                        ?->team
                        ?->name,

                    'event' => $pick
                        ->eventTeamPlayer
                        ?->eventTeam
                        ?->event
                        ?->name,
                ]
            ),
        ]);
    }

    public function offer(
        Draft $draft,
        DraftPoolService $pool
    ): JsonResponse {
        $this->ensureActive($draft);

        $team = $pool->randomTeam($draft);

        if (!$team) {
            return response()->json([
                'message' => 'No eligible team found.',
            ], 404);
        }

        return response()->json([
            'draft' => $this->draftData($draft),

            'offer' => $this->teamData($team),
        ]);
    }

    public function pick(
        Request $request,
        Draft $draft,
        DraftPickService $pickService
    ): JsonResponse {
        $this->ensureActive($draft);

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

        $player = EventTeamPlayer::with([
            'roles.role',
            'eventTeam.team',
            'eventTeam.event',
        ])->findOrFail(
            $validated['event_team_player_id']
        );

        $slot = DraftSlot::with(
            'requiredRole'
        )->findOrFail(
            $validated['draft_slot_id']
        );

        try {
            $pick = $pickService->pickPlayer(
                $draft,
                $player,
                $slot
            );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Player drafted.',

            'pick' => [
                'id' => $pick->id,

                'player' =>
                    $player->player->nickname,

                'slot' =>
                    $slot->slug,

                'team' =>
                    $player->eventTeam->team->name,

                'event' =>
                    $player->eventTeam->event->name,
            ],

            'draft' => $this->draftData(
                $draft->fresh()
            ),
        ]);
    }

    public function reroll(
        Draft $draft,
        RerollService $rerollService,
        DraftOfferService $offerService
    ): JsonResponse {
        $this->ensureActive($draft);

        try {
            /*
             * Aktuelles Offer rerollen.
             */
            $rerollService->reroll(
                $draft
            );

            /*
             * Draft neu laden, weil
             * rerolls_used verändert wurde.
             */
            $draft = $draft->fresh();

            /*
             * current() erstellt automatisch
             * ein neues Offer, da das alte
             * als rerolled markiert wurde.
             */
            $newOffer =
                $offerService->current(
                    $draft
                );

        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' =>
                'Reroll used.',

            'draft' =>
                $this->draftData(
                    $draft
                ),

            'offer' =>
                $this->teamData(
                    $newOffer->eventTeam
                ),
        ]);
    }

    private function draftData(
            Draft $draft
        ): array {
            return [
                'id' => $draft->id,

                'status' => $draft->status,

                'difficulty' => $draft->difficulty,

                'round' => $draft->current_round,

                'max_rerolls' => $draft->max_rerolls,

                'rerolls_used' => $draft->rerolls_used,

                'rerolls_remaining' => max(
                    0,
                    $draft->max_rerolls
                    - $draft->rerolls_used
                ),

                'include_t2' => $draft->include_t2,
            ];
        }

    private function teamData(
        EventTeam $team
    ): array {
        $team->loadMissing([
            'team',
            'event',
            'players.player',
            'players.roles.role',
        ]);

        return [
            'event_team_id' =>
                $team->id,

            'team' => [
                'id' =>
                    $team->team->id,

                'name' =>
                    $team->team->name,
            ],

            'event' => [
                'id' =>
                    $team->event->id,

                'name' =>
                    $team->event->name,

                'year' =>
                    $team->event->year,

                'type' =>
                    $team->event->type,
            ],

            'overall_rating' =>
                $team->overall_rating,

            'players' =>
                $team->players
                    ->where(
                        'status',
                        'starter'
                    )
                    ->values()
                    ->map(
                        fn ($player) => [
                            'event_team_player_id' =>
                                $player->id,

                            'nickname' =>
                                $player->player->nickname,

                            'overall_rating' =>
                                $player->overall_rating,

                            'ratings' => [
                                'entry' =>
                                    $player->entry_rating,

                                'flex' =>
                                    $player->flex_rating,

                                'support' =>
                                    $player->support_rating,

                                'igl' =>
                                    $player->igl_rating,
                            ],

                            'roles' =>
                                $player->roles
                                    ->where(
                                        'is_eligible',
                                        true
                                    )
                                    ->map(
                                        fn ($role) => [
                                            'slug' =>
                                                $role->role->slug,

                                            'rating' =>
                                                $role->rating,

                                            'primary' =>
                                                $role->is_primary,

                                            'secondary' =>
                                                $role->is_secondary,
                                        ]
                                    )
                                    ->values(),
                        ]
                    ),
        ];
    }

    private function ensureActive(
        Draft $draft
    ): void {
        abort_if(
            $draft->status !== 'active',
            422,
            'Draft is not active.'
        );
    }

    public function slots(
        Draft $draft
    ): JsonResponse {
        $slots = DraftSlot::query()
            ->with([
                'requiredRole',
            ])
            ->orderBy(
                'sort_order'
            )
            ->get();
    
        $picks = $draft
            ->picks()
            ->where(
                'pick_type',
                'player'
            )
            ->with([
                'eventTeamPlayer.player',
                'eventTeamPlayer.eventTeam.team',
                'eventTeamPlayer.eventTeam.event',
            ])
            ->get()
            ->keyBy(
                'draft_slot_id'
            );
    
        $data = $slots->map(
            function (
                DraftSlot $slot
            ) use ($picks) {
                $pick = $picks->get(
                    $slot->id
                );
    
                return [
                    'id' =>
                        $slot->id,
    
                    'name' =>
                        $slot->name,
    
                    'slug' =>
                        $slot->slug,
    
                    'sort_order' =>
                        $slot->sort_order,
    
                    'role' => [
                        'id' =>
                            $slot
                                ->requiredRole
                                ?->id,
    
                        'name' =>
                            $slot
                                ->requiredRole
                                ?->name,
    
                        'slug' =>
                            $slot
                                ->requiredRole
                                ?->slug,
                    ],
    
                    'filled' =>
                        $pick !== null,
    
                    'player' =>
                        $pick
                            ? [
                                'event_team_player_id' =>
                                    $pick
                                        ->event_team_player_id,
    
                                'player_id' =>
                                    $pick
                                        ->eventTeamPlayer
                                        ?->player
                                        ?->id,
    
                                'nickname' =>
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
    
                                'pick_number' =>
                                    $pick
                                        ->pick_number,
                            ]
                            : null,
                ];
            }
        );
    
        return response()->json([
            'draft' =>
                $this->draftData(
                    $draft
                ),
    
            'slots' =>
                $data,
        ]);
    }
}