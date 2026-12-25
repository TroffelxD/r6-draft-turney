<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\DraftSlot;
use App\Models\EventTeamPlayer;
use App\Models\Role;
use App\Services\Draft\DraftOfferService;
use App\Services\Draft\DraftPickService;
use App\Services\Draft\DraftPoolService;
use App\Services\Draft\DraftService;
use App\Services\Draft\RerollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use App\Models\EventTeamCoach;

use App\Services\Draft\CoachOfferService;
use App\Services\Draft\CoachPickService;
use App\Services\Draft\CoachPoolService;
use App\Services\Draft\SubstituteOfferService;
use App\Services\Draft\SubstitutePickService;
use App\Services\Draft\SubstitutePoolService;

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
            'draft' => $this->draftData($draft),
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
            'offers.eventTeam.team',
            'offers.eventTeam.event',
        ]);

        return response()->json([
            'draft' => $this->draftData($draft),

            'picks' => $draft
                ->picks
                ->sortBy('pick_number')
                ->values()
                ->map(
                    fn ($pick) => [
                        'id' => $pick->id,

                        'pick_number' => $pick->pick_number,

                        'pick_type' => $pick->pick_type,

                        'slot' => $pick
                            ->draftSlot
                            ?->slug,

                        'role' => $pick
                            ->draftSlot
                            ?->requiredRole
                            ?->slug,

                        'player' => $pick
                            ->eventTeamPlayer
                            ?->player
                            ?->nickname,

                        'team' => $pick
                            ->eventTeamPlayer
                            ?->eventTeam
                            ?->displayName(),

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
        DraftOfferService $offerService,
        DraftPoolService $poolService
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
                'message' => $exception->getMessage(),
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

            'roll_candidates' => $poolService->rollCandidates(
                $draft,
                $offer->eventTeam
            ),
        ]);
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
                    'id' => $slot->id,

                    'name' => $slot->name,

                    'slug' => $slot->slug,

                    'sort_order' => $slot->sort_order,

                    'role' => [
                        'id' => $slot
                            ->requiredRole
                            ?->id,

                        'name' => $slot
                            ->requiredRole
                            ?->name,

                        'slug' => $slot
                            ->requiredRole
                            ?->slug,
                    ],

                    'filled' => $pick !== null,

                    'player' => $pick
                            ? [
                                'event_team_player_id' => $pick
                                    ->event_team_player_id,

                                'player_id' => $pick
                                    ->eventTeamPlayer
                                    ?->player
                                    ?->id,

                                'portrait_url' => $pick->eventTeamPlayer?->portrait_url,
                                'nickname' => $pick
                                    ->eventTeamPlayer
                                    ?->player
                                    ?->nickname,

                                'team' => $pick
                                    ->eventTeamPlayer
                                    ?->eventTeam
                                    ?->displayName(),

                                'event' => $pick
                                    ->eventTeamPlayer
                                    ?->eventTeam
                                    ?->event
                                    ?->name,

                                'overall_rating' => $pick->eventTeamPlayer?->overall_rating,

                                'pick_number' => $pick
                                    ->pick_number,
                            ]
                            : null,
                ];
            }
        );

        return response()->json([
            'draft' => $this->draftData(
                $draft
            ),

            'slots' => $data,
        ]);
    }

    public function pick(
        Request $request,
        Draft $draft,
        DraftPickService $pickService
    ): JsonResponse {
        $this->ensurePlayerDraftActive(
            $draft
        );

        $validated =
            $request->validate([
                'draft_offer_id' => [
                    'required',
                    'integer',
                    'exists:draft_offers,id',
                ],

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

        /*
         * Exakt das vom Frontend übermittelte
         * Offer laden.
         */
        $offer = DraftOffer::query()
            ->where(
                'id',
                $validated[
                    'draft_offer_id'
                ]
            )
            ->where(
                'draft_id',
                $draft->id
            )
            ->first();

        if ($offer === null) {
            return response()->json([
                'message' => sprintf(
                    'Offer #%d was not found for Draft #%d.',
                    $validated[
                        'draft_offer_id'
                    ],
                    $draft->id
                ),
            ], 422);
        }

        $player =
            EventTeamPlayer::query()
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

        $slot =
            DraftSlot::query()
                ->with(
                    'requiredRole'
                )
                ->findOrFail(
                    $validated[
                        'draft_slot_id'
                    ]
                );

        try {
            $pick =
                $pickService
                    ->pickPlayer(
                        $draft,
                        $offer,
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

                'pick_number' => $pick->pick_number,

                'slot' => $pick
                    ->draftSlot
                    ?->slug,

                'role' => $pick
                    ->draftSlot
                    ?->requiredRole
                    ?->slug,

                'player' => $pick
                    ->eventTeamPlayer
                    ?->player
                    ?->nickname,

                'team' => $pick
                    ->eventTeamPlayer
                    ?->eventTeam
                    ?->displayName(),

                'event' => $pick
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

    public function reroll(
        Draft $draft,
        RerollService $rerollService,
        DraftOfferService $offerService,
        DraftPoolService $poolService
    ): JsonResponse {
        $this->ensurePlayerDraftActive(
            $draft
        );

        try {
            $offerService->current(
                $draft
            );

            $rerollService->reroll(
                $draft
            );

            $draft = $draft->fresh();

            $newOffer =
                $offerService->current(
                    $draft
                );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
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
            'message' => 'Reroll used.',

            'draft' => $this->draftData(
                $draft
            ),

            'offer' => $this->offerData(
                $newOffer
            ),

            'roll_candidates' => $poolService->rollCandidates(
                $draft,
                $newOffer->eventTeam
            ),
        ]);
    }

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
    
        $coachPick = $draft
            ->picks()
            ->where(
                'pick_type',
                'coach'
            )
            ->with([
                'eventTeamCoach.coach',
                'eventTeamCoach.eventTeam.team',
                'eventTeamCoach.eventTeam.event',
            ])
            ->first();

        $substitutePicks = $draft
            ->picks()
            ->where(
                'pick_type',
                'substitute'
            )
            ->with([
                'eventTeamPlayer.player',
                'eventTeamPlayer.eventTeam.team',
            ])
            ->orderBy(
                'pick_number'
            )
            ->get();
    
        return [
            'id' =>
                $draft->id,
    
            'status' =>
                $draft->status,
    
            'phase' =>
                $draft->phase,
    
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
    
            'coach' =>
                $coachPick
                    ? [
                        'event_team_coach_id' =>
                            $coachPick
                                ->event_team_coach_id,
    
                        'nickname' =>
                            $coachPick
                                ->eventTeamCoach
                                ?->coach
                                ?->nickname,
    
                        'role' =>
                            $coachPick
                                ->eventTeamCoach
                                ?->role,
    
                        'team' =>
                            $coachPick
                                ->eventTeamCoach
                                ?->eventTeam
                                ?->displayName(),
    
                        'event' =>
                            $coachPick
                                ->eventTeamCoach
                                ?->eventTeam
                                ?->event
                                ?->name,
                    ]
                    : null,
            'substitutes' =>
                $substitutePicks
                    ->map(
                        fn ($pick) => [
                            'event_team_player_id' =>
                                $pick
                                    ->event_team_player_id,
            
                            'portrait_url' => $pick->eventTeamPlayer?->portrait_url,
                            'nickname' =>
                                $pick
                                    ->eventTeamPlayer
                                    ?->player
                                    ?->nickname,
            
                            'team' =>
                                $pick
                                    ->eventTeamPlayer
                                    ?->eventTeam
                                    ?->displayName(),
            
                            'overall_rating' =>
                                $pick
                                    ->eventTeamPlayer
                                    ?->overall_rating,
                        ]
                    )
                    ->values(),
        ];
    }

    private function offerData(
        DraftOffer $offer
    ): array {
        $eventTeam =
            $offer->eventTeam;

        return [
            /*
             * EXTREM WICHTIG:
             *
             * Das ist die ID aus draft_offers,
             * NICHT event_team_id.
             *
             * Diese ID braucht Vue später
             * für POST /pick.
             */
            'id' => $offer->id,

            'round' => $offer->round,

            'event_team_id' => $eventTeam->id,

            'team' => [
                'logo_url' => $eventTeam->logo_url,
                'id' => $eventTeam
                    ->team
                    ?->id,

                'name' => $eventTeam
                    ->displayName(),
            ],

            'event' => [
                'id' => $eventTeam
                    ->event
                    ?->id,

                'name' => $eventTeam
                    ->event
                    ?->name,

                'slug' => $eventTeam
                    ->event
                    ?->slug,

                'year' => $eventTeam
                    ->event
                    ?->year,

                'type' => $eventTeam
                    ->event
                    ?->type,

                'competitive_level' => $eventTeam
                    ->event
                    ?->competitive_level,
            ],

            'team_rating' => $eventTeam
                ->overall_rating,

            'players' => $eventTeam
                ->players
                ->where(
                    'status',
                    'starter'
                )
                ->values()
                ->map(
                    fn ($player) => [
                        'event_team_player_id' => $player->id,

                        'player_id' => $player
                            ->player
                            ?->id,

                        'portrait_url' => $player->portrait_url,
                        'nickname' => $player
                            ->player
                            ?->nickname,

                        'status' => $player->status,

                        'overall_rating' => $player
                            ->overall_rating,

                        'ratings' => [
                            'entry' => $player
                                ->entry_rating,

                            'flex' => $player
                                ->flex_rating,

                            'support' => $player
                                ->support_rating,

                            'igl' => $player
                                ->igl_rating,
                        ],

                        'draft_role' => $player->draft_role,
                        'role_source' => $player->role_source,
                        'role_source_url' => $player->role_source_url,
                        'historical_role' => [
                            'primary' => $player
                                ->primary_role,

                            'secondary' => $player
                                ->secondary_role,

                            'is_igl' => (bool)
                                $player
                                    ->is_igl,
                        ],

                        'eligible_roles' => $this
                            ->eligibleRolesForPlayer(
                                $player
                            ),
                    ]
                ),
        ];
    }

    private function eligibleRolesForPlayer(
        EventTeamPlayer $player
    ): array {
        $roles = $player
            ->roles
            ->where(
                'is_eligible',
                true
            )
            ->map(
                fn ($playerRole) => [
                    'id' => $playerRole
                        ->role
                        ->id,

                    'slug' => $playerRole
                        ->role
                        ->slug,

                    'name' => $playerRole
                        ->role
                        ->name,

                    'rating' => $playerRole
                        ->rating,

                    'primary' => (bool)
                        $playerRole
                            ->is_primary,

                    'secondary' => (bool)
                        $playerRole
                            ->is_secondary,

                    'confidence' => $playerRole
                        ->confidence,
                ]
            )
            ->values()
            ->all();

        if (! $player->is_igl) {
            return $roles;
        }

        $existingSlugs = collect(
            $roles
        )->pluck(
            'slug'
        );

        $wildcardRoles = Role::query()
            ->whereIn(
                'slug',
                ['igl']
            )
            ->get();

        foreach (
            $wildcardRoles as $role
        ) {
            if (
                $existingSlugs->contains(
                    $role->slug
                )
            ) {
                continue;
            }

            $roles[] = [
                'id' => $role->id,

                'slug' => $role->slug,

                'name' => $role->name,

                'rating' => match (
                    $role->slug
                ) {
                    'entry' => $player
                        ->entry_rating,

                    'flex' => $player
                        ->flex_rating,

                    'support' => $player
                        ->support_rating,

                    'igl' => $player
                        ->igl_rating,

                    default => null,
                },

                'primary' => false,

                'secondary' => false,

                'confidence' => null,
            ];
        }

        return $roles;
    }

    private function ensurePlayerDraftActive(
        Draft $draft
    ): void {
        abort_if(
            $draft->status !== 'active',
            422,
            'Draft is not active.'
        );

        abort_if(
            $draft->phase !== 'players',
            422,
            'Player draft is already complete.'
        );
    }

    public function coachOffer(
        Draft $draft,
        CoachOfferService $offerService,
        CoachPoolService $poolService
    ): JsonResponse {
        try {
            $offer =
                $offerService->current(
                    $draft
                );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 422);
        }

        $offer->loadMissing([
            'eventTeam.team',
            'eventTeam.event',
            'eventTeam.coaches.coach',
        ]);

        return response()->json([
            'draft' =>
                $this->draftData(
                    $draft
                ),

            'offer' => [
                'id' =>
                    $offer->id,

                'event_team_id' =>
                    $offer->event_team_id,

                'team' => [
                    'logo_url' => $offer->eventTeam->logo_url,
                    'id' =>
                        $offer
                            ->eventTeam
                            ->team
                            ?->id,

                    'name' =>
                        $offer
                            ->eventTeam
                            ->displayName(),
                ],

                'event' => [
                    'id' =>
                        $offer
                            ->eventTeam
                            ->event
                            ?->id,

                    'name' =>
                        $offer
                            ->eventTeam
                            ->event
                            ?->name,

                    'year' =>
                        $offer
                            ->eventTeam
                            ->event
                            ?->year,
                ],

                'coaches' =>
                    $offer
                        ->eventTeam
                        ->coaches
                        ->map(
                            fn ($coach) => [
                                'event_team_coach_id' =>
                                    $coach->id,

                                'coach_id' =>
                                    $coach
                                        ->coach
                                        ?->id,

                                'nickname' =>
                                    $coach
                                        ->coach
                                        ?->nickname,

                                'portrait_url' => $coach->portrait_url,
                                'source_url' => $coach->source_url,
                                'active_from' => $coach->active_from,
                                'active_until' => $coach->active_until,
                                'role' =>
                                    $coach->role,

                                'overall_rating' =>
                                    $coach
                                        ->overall_rating,

                                'ratings' => [
                                    'strategy' =>
                                        $coach
                                            ->strategy_rating,

                                    'adaptability' =>
                                        $coach
                                            ->adaptability_rating,

                                    'map_pool' =>
                                        $coach
                                            ->map_pool_rating,
                                ],
                            ]
                        )
                        ->values(),
            ],

            'roll_candidates' =>
                $poolService
                    ->rollCandidates(
                        $draft,
                        $offer->eventTeam
                    ),
        ]);
    }

    public function coachPick(
        Request $request,
        Draft $draft,
        CoachPickService $pickService
    ): JsonResponse {
        $validated =
            $request->validate([
                'draft_offer_id' => [
                    'required',
                    'integer',
                    'exists:draft_offers,id',
                ],
    
                'event_team_coach_id' => [
                    'required',
                    'integer',
                    'exists:event_team_coaches,id',
                ],
            ]);
    
        $offer = DraftOffer::query()
            ->where(
                'draft_id',
                $draft->id
            )
            ->findOrFail(
                $validated[
                    'draft_offer_id'
                ]
            );
    
        $coach = EventTeamCoach::query()
            ->with([
                'coach',
                'eventTeam.team',
                'eventTeam.event',
            ])
            ->findOrFail(
                $validated[
                    'event_team_coach_id'
                ]
            );
    
        try {
            $pick =
                $pickService->pick(
                    $draft,
                    $offer,
                    $coach
                );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 422);
        }
    
        return response()->json([
            'message' =>
                'Coach drafted.',
    
            'coach' => [
                'nickname' =>
                    $pick
                        ->eventTeamCoach
                        ?->coach
                        ?->nickname,
    
                'team' =>
                    $pick
                        ->eventTeamCoach
                        ?->eventTeam
                        ?->displayName(),
    
                'event' =>
                    $pick
                        ->eventTeamCoach
                        ?->eventTeam
                        ?->event
                        ?->name,
            ],
    
            'draft' =>
                $this->draftData(
                    $draft->fresh()
                ),
        ]);
    }

    public function substituteOffer(
        Draft $draft,
        SubstituteOfferService $offerService,
        SubstitutePoolService $poolService
    ): JsonResponse {
        try {
            $offer =
                $offerService->current(
                    $draft
                );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 422);
        }

        $players =
            $poolService
                ->eligiblePlayers(
                    $draft,
                    $offer->eventTeam
                );

        return response()->json([
            'draft' =>
                $this->draftData(
                    $draft
                ),

            'offer' => [
                'id' =>
                    $offer->id,

                'phase' =>
                    $offer->phase,

                'event_team_id' =>
                    $offer->event_team_id,

                'team' => [
                    'logo_url' => $offer->eventTeam->logo_url,
                    'id' =>
                        $offer
                            ->eventTeam
                            ->team
                            ?->id,

                    'name' =>
                        $offer
                            ->eventTeam
                            ->displayName(),
                ],

                'event' => [
                    'id' =>
                        $offer
                            ->eventTeam
                            ->event
                            ?->id,

                    'name' =>
                        $offer
                            ->eventTeam
                            ->event
                            ?->name,

                    'year' =>
                        $offer
                            ->eventTeam
                            ->event
                            ?->year,
                ],

                'players' =>
                    $players
                        ->map(
                            fn (
                                $player
                            ) => [
                                'event_team_player_id' =>
                                    $player->id,

                                'player_id' =>
                                    $player
                                        ->player
                                        ?->id,

                                'portrait_url' => $player->portrait_url,
                                'nickname' =>
                                    $player
                                        ->player
                                        ?->nickname,

                                'historical_status' =>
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

                                'draft_role' => $player->draft_role,
                                'role_source' => $player->role_source,
                                'role_source_url' => $player->role_source_url,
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
                            ]
                        )
                        ->values(),
            ],

            'roll_candidates' =>
                $poolService
                    ->rollCandidates(
                        $draft,
                        $offer->eventTeam
                    ),
        ]);
    }
    public function substitutePick(
        Request $request,
        Draft $draft,
        SubstitutePickService $pickService
    ): JsonResponse {
        $validated =
            $request->validate([
                'draft_offer_id' => [
                    'required',
                    'integer',
                    'exists:draft_offers,id',
                ],

                'event_team_player_id' => [
                    'required',
                    'integer',
                    'exists:event_team_players,id',
                ],
            ]);

        $offer = DraftOffer::query()
            ->where(
                'draft_id',
                $draft->id
            )
            ->findOrFail(
                $validated[
                    'draft_offer_id'
                ]
            );

        $player =
            EventTeamPlayer::query()
                ->with([
                    'player',
                    'eventTeam.team',
                    'eventTeam.event',
                ])
                ->findOrFail(
                    $validated[
                        'event_team_player_id'
                    ]
                );

        try {
            $pick =
                $pickService->pick(
                    $draft,
                    $offer,
                    $player
                );
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' =>
                    $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' =>
                'Substitute drafted.',

            'substitute' => [
                'portrait_url' => $pick->eventTeamPlayer?->portrait_url,
                'nickname' =>
                    $pick
                        ->eventTeamPlayer
                        ?->player
                        ?->nickname,

                'team' =>
                    $pick
                        ->eventTeamPlayer
                        ?->eventTeam
                        ?->displayName(),

                'event' =>
                    $pick
                        ->eventTeamPlayer
                        ?->eventTeam
                        ?->event
                        ?->name,

                'overall_rating' =>
                    $pick
                        ->eventTeamPlayer
                        ?->overall_rating,
            ],

            'draft' =>
                $this->draftData(
                    $draft->fresh()
                ),
        ]);
    }
}
