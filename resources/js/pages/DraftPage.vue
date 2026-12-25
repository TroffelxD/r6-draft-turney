<script setup>
import {
    computed,
    ref,
} from 'vue';

import TeamOffer from '../components/draft/TeamOffer.vue';
import TeamRoll from '../components/draft/TeamRoll.vue';
import DraftRoster from '../components/draft/DraftRoster.vue';
import CoachOffer from '../components/draft/CoachOffer.vue';
import SubstituteOffer from '../components/draft/SubstituteOffer.vue';

/*
|--------------------------------------------------------------------------
| Main Draft State
|--------------------------------------------------------------------------
*/

const draft = ref(null);

const draftId = ref(null);

function openTournament() {
    window.location.assign('/draft?tournament=' + draftId.value);
}

const slots = ref([]);

const difficulty = ref(
    'normal'
);

const loading = ref(false);

const error = ref(null);

/*
|--------------------------------------------------------------------------
| Player Draft State
|--------------------------------------------------------------------------
*/

const offer = ref(null);

const pendingOffer =
    ref(null);

const activeOfferId =
    ref(null);

const selectedPlayer =
    ref(null);

const selectedSlot =
    ref(null);

/*
|--------------------------------------------------------------------------
| Coach State
|--------------------------------------------------------------------------
*/

const coachOffer =
    ref(null);

const pendingCoachOffer =
    ref(null);

const selectedCoach =
    ref(null);

/*
|--------------------------------------------------------------------------
| Substitute State
|--------------------------------------------------------------------------
*/

const substituteOffer =
    ref(null);

const pendingSubstituteOffer =
    ref(null);

const selectedSubstitute =
    ref(null);

/*
|--------------------------------------------------------------------------
| Roll State
|--------------------------------------------------------------------------
*/

const rolling =
    ref(false);

const rollCandidates =
    ref([]);

const rollType =
    ref(null);

/*
|--------------------------------------------------------------------------
| Difficulty
|--------------------------------------------------------------------------
*/

const difficulties = [
    {
        slug: 'easy',
        name: 'Easy',
        description:
            'More rerolls and stronger team pool.',
        rerolls: 8,
    },

    {
        slug: 'normal',
        name: 'Normal',
        description:
            'Balanced draft experience.',
        rerolls: 5,
    },

    {
        slug: 'hard',
        name: 'Hard',
        description:
            'Smaller margin for error.',
        rerolls: 3,
    },

    {
        slug: 'expert',
        name: 'Expert',
        description:
            'Only one reroll available.',
        rerolls: 1,
    },

    {
        slug: 'legend',
        name: 'Legend',
        description:
            'No rerolls. Make every pick count.',
        rerolls: 0,
    },
];

/*
|--------------------------------------------------------------------------
| Computed
|--------------------------------------------------------------------------
*/

const draftStarted =
    computed(() => {
        return (
            draft.value !== null
        );
    });

const draftCompleted =
    computed(() => {
        return (
            draft.value?.status ===
                'completed'
            &&
            draft.value?.phase ===
                'completed'
        );
    });

const currentPhaseLabel =
    computed(() => {
        switch (
            draft.value?.phase
        ) {
            case 'players':
                return 'Player Draft';

            case 'coach':
                return 'Coach Draft';

            case 'substitute_1':
                return 'Substitute 1';

            case 'substitute_2':
                return 'Substitute 2';

            case 'completed':
                return 'Completed';

            default:
                return 'Draft';
        }
    });

const progress =
    computed(() => {
        if (!draft.value) {
            return 0;
        }

        const players =
            draft.value
                .players_drafted
            ?? 0;

        const coach =
            draft.value.coach
                ? 1
                : 0;

        const subs =
            draft.value
                .substitutes
                ?.length
            ?? 0;

        /*
         * 5 Spieler
         * + Coach
         * + 2 Subs
         *
         * = 8 Picks
         */
        return Math.min(
            100,
            Math.round(
                (
                    (
                        players +
                        coach +
                        subs
                    )
                    / 8
                )
                * 100
            )
        );
    });

/*
|--------------------------------------------------------------------------
| HTTP
|--------------------------------------------------------------------------
*/

async function request(
    url,
    options = {}
) {
    const response =
        await fetch(
            url,
            {
                ...options,

                headers: {
                    Accept:
                        'application/json',

                    'Content-Type':
                        'application/json',

                    ...(options.headers
                        ?? {}),
                },
            }
        );

    let data = {};

    try {
        data =
            await response.json();
    } catch {
        data = {};
    }

    if (!response.ok) {
        /*
         * Laravel validation error.
         */
        if (data.errors) {
            const firstError =
                Object.values(
                    data.errors
                )
                    .flat()
                    .find(Boolean);

            throw new Error(
                firstError
                ?? data.message
                ?? 'Request failed.'
            );
        }

        throw new Error(
            data.message
            ?? `Request failed (${response.status}).`
        );
    }

    return data;
}

/*
|--------------------------------------------------------------------------
| Draft Start
|--------------------------------------------------------------------------
*/

async function startDraft() {
    loading.value =
        true;

    error.value =
        null;

    resetDraftUI();

    try {
        const data =
            await request(
                '/api/drafts',
                {
                    method: 'POST',

                    body:
                        JSON.stringify({
                            difficulty:
                                difficulty.value,
                        }),
                }
            );

        draft.value =
            data.draft;

        draftId.value =
            data.draft.id;

        await loadSlots();

        await loadCurrentPhase();
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to start draft:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

function resetDraftUI() {
    draft.value =
        null;

    draftId.value =
        null;

    slots.value =
        [];

    offer.value =
        null;

    pendingOffer.value =
        null;

    activeOfferId.value =
        null;

    selectedPlayer.value =
        null;

    selectedSlot.value =
        null;

    coachOffer.value =
        null;

    pendingCoachOffer.value =
        null;

    selectedCoach.value =
        null;

    substituteOffer.value =
        null;

    pendingSubstituteOffer.value =
        null;

    selectedSubstitute.value =
        null;

    rollCandidates.value =
        [];

    rolling.value =
        false;

    rollType.value =
        null;
}

/*
|--------------------------------------------------------------------------
| Phase Router
|--------------------------------------------------------------------------
*/

async function loadCurrentPhase() {
    if (!draft.value) {
        return;
    }

    switch (
        draft.value.phase
    ) {
        case 'players':
            await loadOffer();

            break;

        case 'coach':
            await loadCoachOffer();

            break;

        case 'substitute_1':
        case 'substitute_2':
            await loadSubstituteOffer();

            break;

        case 'completed':
            rolling.value =
                false;

            rollType.value =
                null;

            break;
    }
}

/*
|--------------------------------------------------------------------------
| Slots
|--------------------------------------------------------------------------
*/

async function loadSlots() {
    if (!draftId.value) {
        return;
    }

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/slots`
            );

        slots.value =
            data.slots ?? [];
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to load slots:',
            exception
        );
    }
}

/*
|--------------------------------------------------------------------------
| Player Offer
|--------------------------------------------------------------------------
*/

async function loadOffer() {
    if (!draftId.value) {
        return;
    }

    loading.value =
        true;

    error.value =
        null;

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/offer`
            );

        draft.value =
            data.draft;

        startOfferRoll(
            data
        );
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to load player offer:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

function startOfferRoll(
    data
) {
    selectedPlayer.value =
        null;

    selectedSlot.value =
        null;

    rollType.value =
        'players';

    if (!Number.isSafeInteger(data.offer?.id) || data.offer.id <= 0) {
        activeOfferId.value = null;
        error.value = 'Invalid draft offer.';

        offer.value =
            null;

        pendingOffer.value =
            null;

        rolling.value =
            false;

        return;
    }

    activeOfferId.value =
        data.offer.id;

    pendingOffer.value =
        data.offer;

    rollCandidates.value =
        data.roll_candidates
        ?? [];

    if (
        rollCandidates.value
            .length <= 1
    ) {
        offer.value =
            pendingOffer.value;

        pendingOffer.value =
            null;

        rolling.value =
            false;

        return;
    }

    offer.value =
        null;

    rolling.value =
        true;
}

/*
|--------------------------------------------------------------------------
| Role Helpers
|--------------------------------------------------------------------------
*/

function getSlotRoleSlug(
    slot
) {
    return (
        slot?.required_role?.slug ??
        slot?.requiredRole?.slug ??
        slot?.role?.slug ??
        slot?.role_slug ??
        null
    );
}

function slotIsFilled(
    slot
) {
    return (
        Boolean(slot?.filled) ||
        Boolean(slot?.pick) ||
        Boolean(slot?.draft_pick) ||
        Boolean(slot?.player)
    );
}

function getPlayerRoleSlugs(
    player
) {
    if (!player) {
        return [];
    }

    const roles = [];

    /*
     * Backend roles.
     */
    for (
        const role
        of player.eligible_roles
        ?? []
    ) {
        if (role?.slug) {
            roles.push(
                role.slug
            );
        }
    }

    /*
     * Zwei beste Role Ratings.
     */
    const ratingRoles = [
        {
            slug: 'entry',
            rating:
                player.ratings
                    ?.entry,
        },

        {
            slug: 'flex',
            rating:
                player.ratings
                    ?.flex,
        },

        {
            slug: 'support',
            rating:
                player.ratings
                    ?.support,
        },

        {
            slug: 'igl',
            rating:
                player.ratings
                    ?.igl,
        },
    ]
        .filter(
            item =>
                item.rating !==
                    null
                &&
                item.rating !==
                    undefined
        )
        .sort(
            (a, b) =>
                b.rating -
                a.rating
        )
        .slice(
            0,
            2
        )
        .map(
            item => item.slug
        );

    roles.push(
        ...ratingRoles
    );

    if (
        player
            .historical_role
            ?.is_igl
    ) {
        roles.push(
            'igl'
        );
    }

    return [
        ...new Set(roles),
    ];
}

function playerCanFillSlot(
    player,
    slot
) {
    if (
        !player ||
        !slot
    ) {
        return false;
    }

    if (
        slotIsFilled(slot)
    ) {
        return false;
    }

    const roleSlug =
        getSlotRoleSlug(
            slot
        );

    if (!roleSlug) {
        return false;
    }

    return getPlayerRoleSlugs(
        player
    ).includes(
        roleSlug
    );
}

/*
|--------------------------------------------------------------------------
| Player Selection
|--------------------------------------------------------------------------
*/

function selectPlayer(
    player
) {
    if (
        loading.value ||
        rolling.value
    ) {
        return;
    }

    /*
     * Deselect.
     */
    if (
        selectedPlayer.value
            ?.event_team_player_id
        ===
        player.event_team_player_id
    ) {
        selectedPlayer.value =
            null;

        selectedSlot.value =
            null;

        return;
    }

    selectedPlayer.value =
        player;

    error.value =
        null;

    /*
     * Wenn bereits ausgewählter
     * Slot nicht mehr passt:
     * reset.
     */
    if (
        selectedSlot.value
        &&
        !playerCanFillSlot(
            player,
            selectedSlot.value
        )
    ) {
        selectedSlot.value =
            null;
    }

    /*
     * Eligible Slots suchen.
     */
    const eligibleSlots =
        slots.value.filter(
            slot =>
                playerCanFillSlot(
                    player,
                    slot
                )
        );

    /*
     * Nur eine mögliche Rolle:
     * automatisch auswählen.
     */
    if (
        eligibleSlots.length ===
        1
    ) {
        selectedSlot.value =
            eligibleSlots[0];
    }
}

function selectSlot(
    slot
) {
    if (
        loading.value ||
        rolling.value ||
        !selectedPlayer.value
    ) {
        return;
    }

    if (
        !playerCanFillSlot(
            selectedPlayer.value,
            slot
        )
    ) {
        return;
    }

    if (
        selectedSlot.value
            ?.id ===
        slot.id
    ) {
        selectedSlot.value =
            null;

        return;
    }

    selectedSlot.value =
        slot;

    error.value =
        null;
}

/*
|--------------------------------------------------------------------------
| Player Pick
|--------------------------------------------------------------------------
*/

async function pickPlayer() {
    if (
        loading.value ||
        rolling.value
    ) {
        return;
    }

    if (!selectedPlayer.value) {
        error.value =
            'Please select a player.';

        return;
    }

    if (!selectedSlot.value) {
        error.value =
            'Please select a roster slot.';

        return;
    }

    const offerId =
        offer.value?.id
        ??
        activeOfferId.value
        ??
        pendingOffer.value?.id
        ??
        null;

    if (!offerId) {
        error.value =
            'Player offer ID is missing.';

        return;
    }

    loading.value =
        true;

    error.value =
        null;

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/pick`,
                {
                    method: 'POST',

                    body:
                        JSON.stringify({
                            draft_offer_id:
                                offerId,

                            event_team_player_id:
                                selectedPlayer
                                    .value
                                    .event_team_player_id,

                            draft_slot_id:
                                selectedSlot
                                    .value
                                    .id,
                        }),
                }
            );

        draft.value =
            data.draft;

        selectedPlayer.value =
            null;

        selectedSlot.value =
            null;

        offer.value =
            null;

        pendingOffer.value =
            null;

        activeOfferId.value =
            null;

        await loadSlots();

        await loadCurrentPhase();
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to draft player:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

/*
|--------------------------------------------------------------------------
| Player Reroll
|--------------------------------------------------------------------------
*/

async function reroll() {
    if (
        loading.value ||
        rolling.value
    ) {
        return;
    }

    if (
        (
            draft.value
                ?.rerolls_remaining
            ?? 0
        ) <= 0
    ) {
        return;
    }

    loading.value =
        true;

    error.value =
        null;

    selectedPlayer.value =
        null;

    selectedSlot.value =
        null;

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/reroll`,
                {
                    method: 'POST',

                    body:
                        JSON.stringify({}),
                }
            );

        draft.value =
            data.draft;

        startOfferRoll(
            data
        );
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to reroll:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

/*
|--------------------------------------------------------------------------
| Coach Offer
|--------------------------------------------------------------------------
*/

async function loadCoachOffer() {
    if (!draftId.value) {
        return;
    }

    loading.value =
        true;

    error.value =
        null;

    selectedCoach.value =
        null;

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/coach-offer`
            );

        draft.value =
            data.draft;

        pendingCoachOffer.value =
            data.offer;

        rollCandidates.value =
            data.roll_candidates
            ?? [];

        rollType.value =
            'coach';

        if (
            rollCandidates.value
                .length <= 1
        ) {
            coachOffer.value =
                data.offer;

            pendingCoachOffer.value =
                null;

            rolling.value =
                false;

            return;
        }

        coachOffer.value =
            null;

        rolling.value =
            true;
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to load coach offer:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

function selectCoach(
    coach
) {
    if (
        loading.value ||
        rolling.value
    ) {
        return;
    }

    if (
        selectedCoach.value
            ?.event_team_coach_id
        ===
        coach.event_team_coach_id
    ) {
        selectedCoach.value =
            null;

        return;
    }

    selectedCoach.value =
        coach;

    error.value =
        null;
}

async function pickCoach() {
    if (
        loading.value ||
        rolling.value
    ) {
        return;
    }

    if (!coachOffer.value) {
        error.value =
            'No coach offer available.';

        return;
    }

    if (!selectedCoach.value) {
        error.value =
            'Please select a coach.';

        return;
    }

    loading.value =
        true;

    error.value =
        null;

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/coach-pick`,
                {
                    method: 'POST',

                    body:
                        JSON.stringify({
                            draft_offer_id:
                                coachOffer
                                    .value
                                    .id,

                            event_team_coach_id:
                                selectedCoach
                                    .value
                                    .event_team_coach_id,
                        }),
                }
            );

        draft.value =
            data.draft;

        coachOffer.value =
            null;

        pendingCoachOffer.value =
            null;

        selectedCoach.value =
            null;

        await loadCurrentPhase();
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to draft coach:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

/*
|--------------------------------------------------------------------------
| Substitute Offer
|--------------------------------------------------------------------------
*/

async function loadSubstituteOffer() {
    if (!draftId.value) {
        return;
    }

    loading.value =
        true;

    error.value =
        null;

    selectedSubstitute.value =
        null;

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/substitute-offer`
            );

        draft.value =
            data.draft;

        pendingSubstituteOffer.value =
            data.offer;

        rollCandidates.value =
            data.roll_candidates
            ?? [];

        rollType.value =
            'substitute';

        if (
            rollCandidates.value
                .length <= 1
        ) {
            substituteOffer.value =
                data.offer;

            pendingSubstituteOffer.value =
                null;

            rolling.value =
                false;

            return;
        }

        substituteOffer.value =
            null;

        rolling.value =
            true;
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to load substitute offer:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

function selectSubstitute(
    player
) {
    if (
        loading.value ||
        rolling.value
    ) {
        return;
    }

    if (
        selectedSubstitute.value
            ?.event_team_player_id
        ===
        player.event_team_player_id
    ) {
        selectedSubstitute.value =
            null;

        return;
    }

    selectedSubstitute.value =
        player;

    error.value =
        null;
}

async function pickSubstitute() {
    if (
        loading.value ||
        rolling.value
    ) {
        return;
    }

    if (
        !substituteOffer.value
    ) {
        error.value =
            'No substitute offer available.';

        return;
    }

    if (
        !selectedSubstitute.value
    ) {
        error.value =
            'Please select a substitute.';

        return;
    }

    loading.value =
        true;

    error.value =
        null;

    try {
        const data =
            await request(
                `/api/drafts/${draftId.value}/substitute-pick`,
                {
                    method: 'POST',

                    body:
                        JSON.stringify({
                            draft_offer_id:
                                substituteOffer
                                    .value
                                    .id,

                            event_team_player_id:
                                selectedSubstitute
                                    .value
                                    .event_team_player_id,
                        }),
                }
            );

        draft.value =
            data.draft;

        substituteOffer.value =
            null;

        pendingSubstituteOffer.value =
            null;

        selectedSubstitute.value =
            null;

        await loadCurrentPhase();
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to draft substitute:',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

/*
|--------------------------------------------------------------------------
| Roll Finish
|--------------------------------------------------------------------------
*/

function finishOfferRoll() {
    rolling.value =
        false;

    /*
     * PLAYER
     */
    if (
        rollType.value ===
        'players'
    ) {
        if (
            pendingOffer.value
        ) {
            offer.value =
                pendingOffer.value;

            activeOfferId.value =
                pendingOffer
                    .value
                    .id;

            pendingOffer.value =
                null;
        }

        return;
    }

    /*
     * COACH
     */
    if (
        rollType.value ===
        'coach'
    ) {
        if (
            pendingCoachOffer.value
        ) {
            coachOffer.value =
                pendingCoachOffer
                    .value;

            pendingCoachOffer.value =
                null;
        }

        return;
    }

    /*
     * SUBSTITUTE
     */
    if (
        rollType.value ===
        'substitute'
    ) {
        if (
            pendingSubstituteOffer
                .value
        ) {
            substituteOffer.value =
                pendingSubstituteOffer
                    .value;

            pendingSubstituteOffer.value =
                null;
        }
    }
}
</script>

<template>
    <main
        class="min-h-screen bg-zinc-950 text-white"
    >
        <div
            class="mx-auto max-w-[1600px] px-5 py-8 lg:px-8"
        >
            <!-- HEADER -->

            <header
                class="mb-8"
            >
                <div
                    class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between"
                >
                    <div>
                        <p
                            class="text-xs font-bold uppercase tracking-[0.35em] text-zinc-500"
                        >
                            Rainbow Six Siege
                        </p>

                        <h1
                            class="mt-2 text-4xl font-black tracking-tight lg:text-5xl"
                        >
                            Historical Draft
                        </h1>

                        <p
                            class="mt-3 max-w-2xl text-sm leading-6 text-zinc-500"
                        >
                            Build a roster
                            using historical
                            Rainbow Six
                            tournament teams.
                        </p>
                    </div>

                    <div
                        v-if="draftStarted"
                        class="flex flex-wrap gap-2"
                    >
                        <div
                            class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-3"
                        >
                            <p
                                class="text-[9px] font-bold uppercase tracking-wider text-zinc-600"
                            >
                                Phase
                            </p>

                            <p
                                class="mt-1 text-sm font-black"
                            >
                                {{
                                    currentPhaseLabel
                                }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-3"
                        >
                            <p
                                class="text-[9px] font-bold uppercase tracking-wider text-zinc-600"
                            >
                                Difficulty
                            </p>

                            <p
                                class="mt-1 text-sm font-black capitalize"
                            >
                                {{
                                    draft.difficulty
                                }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-3"
                        >
                            <p
                                class="text-[9px] font-bold uppercase tracking-wider text-zinc-600"
                            >
                                Rerolls
                            </p>

                            <p
                                class="mt-1 text-sm font-black"
                            >
                                {{
                                    draft.rerolls_remaining
                                    ?? 0
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- PROGRESS -->

                <div
                    v-if="draftStarted"
                    class="mt-6"
                >
                    <div
                        class="mb-2 flex items-center justify-between"
                    >
                        <p
                            class="text-[10px] font-bold uppercase tracking-wider text-zinc-600"
                        >
                            Draft Progress
                        </p>

                        <p
                            class="text-xs font-bold text-zinc-500"
                        >
                            {{ progress }}%
                        </p>
                    </div>

                    <div
                        class="h-1.5 overflow-hidden rounded-full bg-zinc-900"
                    >
                        <div
                            class="h-full rounded-full bg-white transition-all duration-500"
                            :style="{
                                width:
                                    `${progress}%`
                            }"
                        ></div>
                    </div>
                </div>
            </header>

            <!-- ERROR -->

            <div
                v-if="error"
                class="mb-6 flex items-start justify-between gap-5 rounded-xl border border-red-500/20 bg-red-500/[0.06] px-5 py-4 text-sm text-red-300"
            >
                <span>
                    {{ error }}
                </span>

                <button
                    type="button"
                    class="shrink-0 text-red-400 transition hover:text-red-200"
                    @click="
                        error = null
                    "
                >
                    ✕
                </button>
            </div>

            <!-- START SCREEN -->

            <section
                v-if="!draftStarted"
                class="mx-auto mt-16 max-w-4xl"
            >
                <div
                    class="rounded-3xl border border-zinc-800 bg-zinc-900/40 p-7 lg:p-10"
                >
                    <div
                        class="text-center"
                    >
                        <p
                            class="text-xs font-bold uppercase tracking-[0.3em] text-zinc-500"
                        >
                            New Draft
                        </p>

                        <h2
                            class="mt-3 text-3xl font-black"
                        >
                            Choose your
                            difficulty
                        </h2>

                        <p
                            class="mx-auto mt-3 max-w-xl text-sm leading-6 text-zinc-500"
                        >
                            Difficulty
                            determines the
                            available team
                            pool and number
                            of rerolls.
                        </p>
                    </div>

                    <div
                        class="mt-8 grid gap-3 md:grid-cols-5"
                    >
                        <button
                            v-for="
                                option
                                in difficulties
                            "
                            :key="
                                option.slug
                            "
                            type="button"
                            class="rounded-2xl border p-4 text-left transition"
                            :class="
                                difficulty ===
                                option.slug
                                    ? 'border-white bg-zinc-800 ring-1 ring-white/20'
                                    : 'border-zinc-800 bg-zinc-950/60 hover:border-zinc-600'
                            "
                            @click="
                                difficulty =
                                    option.slug
                            "
                        >
                            <p
                                class="font-black"
                            >
                                {{
                                    option.name
                                }}
                            </p>

                            <p
                                class="mt-2 text-xs leading-5 text-zinc-500"
                            >
                                {{
                                    option.description
                                }}
                            </p>

                            <p
                                class="mt-4 text-[10px] font-bold uppercase tracking-wider text-zinc-600"
                            >
                                {{
                                    option.rerolls
                                }}
                                rerolls
                            </p>
                        </button>
                    </div>

                    <button
                        type="button"
                        class="mt-8 w-full rounded-xl bg-white px-6 py-4 font-black text-black transition hover:bg-zinc-200 disabled:cursor-wait disabled:opacity-60"
                        :disabled="
                            loading
                        "
                        @click="
                            startDraft
                        "
                    >
                        {{
                            loading
                                ? 'Starting Draft...'
                                : 'Start Draft'
                        }}
                    </button>
                </div>
            </section>

            <!-- ACTIVE DRAFT -->

            <section
                v-else
                class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]"
            >
                <!-- LEFT -->

                <div
                    class="min-w-0"
                >
                    <!-- COMPLETE -->

                    <section
                        v-if="
                            draftCompleted
                        "
                        class="rounded-3xl border border-emerald-500/20 bg-emerald-500/[0.04] p-8 lg:p-10"
                    >
                        <p
                            class="text-xs font-black uppercase tracking-[0.35em] text-emerald-400"
                        >
                            Draft Complete
                        </p>

                        <h2
                            class="mt-4 text-4xl font-black lg:text-5xl"
                        >
                            Your team is
                            ready.
                        </h2>

                        <p
                            class="mt-4 max-w-xl leading-7 text-zinc-400"
                        >
                            You have drafted
                            five active
                            players, one
                            coach and two
                            substitutes.
                        </p>

                        <div
                            class="mt-8 grid gap-3 sm:grid-cols-3"
                        >
                            <div
                                class="rounded-2xl border border-zinc-800 bg-zinc-950/70 p-5"
                            >
                                <p
                                    class="text-[10px] font-bold uppercase tracking-wider text-zinc-600"
                                >
                                    Starters
                                </p>

                                <p
                                    class="mt-2 text-3xl font-black"
                                >
                                    5 / 5
                                </p>
                            </div>

                            <div
                                class="rounded-2xl border border-zinc-800 bg-zinc-950/70 p-5"
                            >
                                <p
                                    class="text-[10px] font-bold uppercase tracking-wider text-zinc-600"
                                >
                                    Coach
                                </p>

                                <p
                                    class="mt-2 truncate text-xl font-black"
                                >
                                    {{
                                        draft.coach
                                            ?.nickname
                                        ?? '-'
                                    }}
                                </p>
                            </div>

                            <div
                                class="rounded-2xl border border-zinc-800 bg-zinc-950/70 p-5"
                            >
                                <p
                                    class="text-[10px] font-bold uppercase tracking-wider text-zinc-600"
                                >
                                    Bench
                                </p>

                                <p
                                    class="mt-2 text-3xl font-black"
                                >
                                    {{
                                        draft.substitutes
                                            ?.length
                                        ?? 0
                                    }}
                                    / 2
                                </p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="openTournament"
                            class="mt-8 rounded-xl bg-white px-6 py-3.5 font-black text-black transition hover:bg-zinc-200"
                        >
                            Continue to
                            Tournament
                        </button>
                    </section>

                    <!-- ROLL -->

                    <TeamRoll
                        v-else-if="
                            rolling
                        "
                        :key="
                            `${rollType}-${draft.phase}-${draft.round}`
                        "
                        :candidates="
                            rollCandidates
                        "
                        @finished="
                            finishOfferRoll
                        "
                    />

                    <!-- PLAYER OFFER -->

                    <TeamOffer
                        v-else-if="
                            draft.phase ===
                                'players'
                            &&
                            offer
                        "
                        :key="
                            offer.id
                        "
                        :offer="
                            offer
                        "
                        :selected-player="
                            selectedPlayer
                        "
                        :loading="
                            loading
                        "
                        :rerolls-remaining="
                            draft.rerolls_remaining
                            ?? 0
                        "
                        @select-player="
                            selectPlayer
                        "
                        @reroll="
                            reroll
                        "
                    />

                    <!-- COACH -->

                    <CoachOffer
                        v-else-if="
                            draft.phase ===
                                'coach'
                            &&
                            coachOffer
                        "
                        :key="
                            coachOffer.id
                        "
                        :offer="
                            coachOffer
                        "
                        :selected-coach="
                            selectedCoach
                        "
                        :loading="
                            loading
                        "
                        @select-coach="
                            selectCoach
                        "
                        @confirm="
                            pickCoach
                        "
                    />

                    <!-- SUB -->

                    <SubstituteOffer
                        v-else-if="
                            (
                                draft.phase ===
                                    'substitute_1'
                                ||
                                draft.phase ===
                                    'substitute_2'
                            )
                            &&
                            substituteOffer
                        "
                        :key="
                            `${substituteOffer.id}-${draft.phase}`
                        "
                        :offer="
                            substituteOffer
                        "
                        :selected-player="
                            selectedSubstitute
                        "
                        :loading="
                            loading
                        "
                        @select-player="
                            selectSubstitute
                        "
                        @confirm="
                            pickSubstitute
                        "
                    />

                    <!-- LOADING -->

                    <div
                        v-else
                        class="flex min-h-[420px] items-center justify-center rounded-2xl border border-zinc-800 bg-zinc-900/30"
                    >
                        <div
                            class="text-center"
                        >
                            <div
                                class="mx-auto h-8 w-8 animate-spin rounded-full border-2 border-zinc-700 border-t-white"
                            ></div>

                            <p
                                class="mt-4 text-sm text-zinc-500"
                            >
                                Loading draft...
                            </p>
                        </div>
                    </div>
                </div>

                <!-- RIGHT ROSTER -->

                <DraftRoster
                    :slots="
                        slots
                    "
                    :coach="
                        draft.coach
                    "
                    :substitutes="
                        draft.substitutes
                        ?? []
                    "
                    :selected-slot="
                        selectedSlot
                    "
                    :selected-player="
                        selectedPlayer
                    "
                    :loading="
                        loading ||
                        rolling
                    "
                    @select-slot="
                        selectSlot
                    "
                    @confirm="
                        pickPlayer
                    "
                />
            </section>
        </div>
        <footer class="mx-auto max-w-[1600px] px-5 pb-6 text-center text-xs leading-5 text-zinc-400">
            Data and images from
            <a class="underline" href="https://siege.gg/competitions" target="_blank" rel="noopener noreferrer">SiegeGG</a>
            and <a class="underline" href="https://www.ubisoft.com/en-us/esports/rainbow-six/siege/global-standings" target="_blank" rel="noopener noreferrer">Ubisoft R6 Esports</a>.
            Profiles and coaching records also use
            <a class="underline" href="https://liquipedia.net/rainbowsix/" target="_blank" rel="noopener noreferrer">Liquipedia</a>.
            Portraits and profile roles may differ from the event season. Suggested slots and ratings are calculated for this draft.
        </footer>
    </main>
</template>