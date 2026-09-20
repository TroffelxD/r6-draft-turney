<script setup>
import { computed, ref } from 'vue';
import { getPlayerRoleSlugs } from '../components/draft/playerRoles.js';

import DraftHeader from '../components/draft/DraftHeader.vue';
import TeamOffer from '../components/draft/TeamOffer.vue';
import DraftRoster from '../components/draft/DraftRoster.vue';
import TeamRoll from '../components/draft/TeamRoll.vue';
import CoachOffer from '../components/draft/CoachOffer.vue';

/*
|--------------------------------------------------------------------------
| Draft State
|--------------------------------------------------------------------------
*/

const draft = ref(null);

const offer = ref(null);

const slots = ref([]);

const draftId = ref(null);

const loading = ref(false);
const error = ref(null);

/*
|--------------------------------------------------------------------------
| Player / Slot Selection
|--------------------------------------------------------------------------
*/

const selectedPlayer = ref(null);
const selectedSlot = ref(null);

/*
|--------------------------------------------------------------------------
| Rolling Animation
|--------------------------------------------------------------------------
*/

const rolling = ref(false);

const rollCandidates = ref([]);

const pendingOffer = ref(null);

/*
|--------------------------------------------------------------------------
| Difficulty
|--------------------------------------------------------------------------
*/

const difficulties = [
    'easy',
    'normal',
    'hard',
    'expert',
    'legend',
];

/*
|--------------------------------------------------------------------------
| Computed
|--------------------------------------------------------------------------
*/

const draftFinished = computed(() => draft.value?.status === 'players_complete');

/*
|--------------------------------------------------------------------------
| Request Helper
|--------------------------------------------------------------------------
*/

async function request(
    url,
    options = {}
) {
    const response = await fetch(
        url,
        {
            ...options,
            headers: {
                Accept: 'application/json',

                'Content-Type':
                    'application/json',

                ...options.headers,
            },
        }
    );

    let data = null;

    try {
        data =
            await response.json();
    } catch {
        data = {
            message:
                'Invalid server response.',
        };
    }

    if (!response.ok) {
        throw new Error(
            data.message ??
            'Something went wrong.'
        );
    }

    return data;
}

/*
|--------------------------------------------------------------------------
| Start Draft
|--------------------------------------------------------------------------
*/

async function startDraft(
    difficulty = 'normal'
) {
    loading.value = true;
    error.value = null;

    /*
     * Alten State komplett zurücksetzen.
     */
    draft.value = null;

    offer.value = null;

    pendingOffer.value = null;
    rollCandidates.value = [];

    rolling.value = false;

    selectedPlayer.value = null;
    selectedSlot.value = null;

    slots.value = [];

    try {
        const data =
            await request(
                '/api/drafts',
                {
                    method: 'POST',

                    body:
                        JSON.stringify({
                            difficulty,
                        }),
                }
            );

        draft.value =
            data.draft;

        draftId.value =
            data.draft.id;

        /*
         * Slots und erstes Offer laden.
         */
        await Promise.all([
            loadSlots(),
            loadOffer(),
        ]);
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'Failed to start draft:',
            exception
        );

        /*
         * Falls Erstellung fehlschlägt,
         * wieder Startscreen anzeigen.
         */
        draft.value = null;
        draftId.value = null;
    } finally {
        loading.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| Load Offer
|--------------------------------------------------------------------------
*/

async function loadOffer() {
    if (!draftId.value) {
        return;
    }

    const data =
        await request(
            `/api/drafts/${draftId.value}/offer`
        );

    draft.value =
        data.draft;

    startOfferRoll(
        data
    );
}

/*
|--------------------------------------------------------------------------
| Load Slots
|--------------------------------------------------------------------------
*/

async function loadSlots() {
    if (!draftId.value) {
        return;
    }

    const data =
        await request(
            `/api/drafts/${draftId.value}/slots`
        );

    draft.value =
        data.draft;

    slots.value =
        data.slots;
}

/*
|--------------------------------------------------------------------------
| Select Player
|--------------------------------------------------------------------------
*/

function selectPlayer(
    player
) {
    if (
        rolling.value ||
        loading.value
    ) {
        return;
    }

    /*
     * Gleichen Spieler nochmal anklicken:
     * Auswahl entfernen.
     */
    if (
        selectedPlayer.value
            ?.event_team_player_id
        ===
        player.event_team_player_id
    ) {
        selectedPlayer.value = null;
        selectedSlot.value = null;

        return;
    }

    selectedPlayer.value =
        player;

    selectedSlot.value =
        null;

    error.value = null;

    const roles =
        getPlayerRoleSlugs(
            player
        );

    const possibleSlots =
        slots.value.filter(
            slot =>
                !slot.filled
                &&
                slot.role?.slug
                &&
                roles.includes(
                    slot.role.slug
                )
        );

    /*
     * Nur ein möglicher physischer Slot:
     * automatisch auswählen.
     *
     * Flex → meistens genau 1
     * Entry → meistens Entry 1 + Entry 2
     */
    if (
        possibleSlots.length ===
        1
    ) {
        selectedSlot.value =
            possibleSlots[0];
    }
}

/*
|--------------------------------------------------------------------------
| Select Slot
|--------------------------------------------------------------------------
*/

function selectSlot(
    slot
) {
    if (
        slot.filled ||
        rolling.value ||
        loading.value
    ) {
        return;
    }

    if (
        !selectedPlayer.value
    ) {
        error.value =
            'Please select a player first.';

        return;
    }

    const roles =
        getPlayerRoleSlugs(
            selectedPlayer.value
        );

    if (
        !slot.role?.slug ||
        !roles.includes(
            slot.role.slug
        )
    ) {
        error.value =
            `${selectedPlayer.value.nickname} cannot play this role.`;

        return;
    }

    selectedSlot.value =
        slot;

    error.value = null;
}

/*
|--------------------------------------------------------------------------
| Draft Player
|--------------------------------------------------------------------------
*/

async function pickPlayer() {
    if (
        rolling.value ||
        loading.value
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

    /*
     * Das sichtbare Offer ist die Wahrheit.
     */
    const offerId =
        offer.value?.id ?? null;

    if (!offerId) {
        error.value =
            'The draft offer is invalid. Please start a new draft.';

        return;
    }

    loading.value = true;
    error.value = null;

    try {
        const data = await request(
            `/api/drafts/${draftId.value}/pick`,
            {
                method: 'POST',

                body: JSON.stringify({
                    draft_offer_id:
                        offerId,

                    event_team_player_id:
                        selectedPlayer.value
                            .event_team_player_id,

                    draft_slot_id:
                        selectedSlot.value.id,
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

        error.value =
            null;

        await loadSlots();

        if (
            draft.value.phase ===
            'players'
        ) {
            await loadOffer();
        
            return;
        }

        if (
            draft.value.phase ===
            'coach'
        ) {
            await loadCoachOffer();
        
            return;
        } else {
            rollCandidates.value =
                [];

            rolling.value =
                false;
        }
    } catch (exception) {
        error.value =
            exception.message;

        console.error(
            'BACKEND PICK ERROR',
            exception
        );
    } finally {
        loading.value =
            false;
    }
}

/*
|--------------------------------------------------------------------------
| Reroll
|--------------------------------------------------------------------------
*/

async function reroll() {
    if (
        !draftId.value ||
        loading.value ||
        rolling.value
    ) {
        return;
    }

    loading.value = true;
    error.value = null;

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
        loading.value = false;
    }
}

/*
|--------------------------------------------------------------------------
| Start Team Roll
|--------------------------------------------------------------------------
*/

function startOfferRoll(data) {
    selectedPlayer.value = null;
    selectedSlot.value = null;

    rollType.value =
        'players';

    if (!data.offer) {
        error.value =
            'Server returned no draft offer.';

        offer.value = null;
        pendingOffer.value = null;
        rolling.value = false;

        return;
    }

    activeOfferId.value =
        data.offer.id;

    pendingOffer.value =
        data.offer;

    rollCandidates.value =
        data.roll_candidates ?? [];

    if (
        rollCandidates.value.length <= 1
    ) {
        offer.value =
            pendingOffer.value;

        pendingOffer.value =
            null;

        rolling.value =
            false;

        return;
    }

    offer.value = null;
    rolling.value = true;
}

/*
|--------------------------------------------------------------------------
| Roll Finished
|--------------------------------------------------------------------------
*/

function finishOfferRoll() {
    rolling.value =
        false;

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
                pendingOffer.value.id;

            pendingOffer.value =
                null;
        }

        return;
    }

    if (
        rollType.value ===
        'coach'
    ) {
        if (
            pendingCoachOffer.value
        ) {
            coachOffer.value =
                pendingCoachOffer.value;

            pendingCoachOffer.value =
                null;
        }

        return;
    }
}

async function loadCoachOffer() {
    if (!draftId.value) {
        return;
    }

    loading.value = true;
    error.value = null;

    try {
        const data = await request(
            `/api/drafts/${draftId.value}/coach-offer`
        );

        draft.value =
            data.draft;

        selectedCoach.value =
            null;

        pendingCoachOffer.value =
            data.offer;

        rollCandidates.value =
            data.roll_candidates ?? [];

        rollType.value =
            'coach';

        if (
            rollCandidates.value.length <= 1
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
        const data = await request(
            `/api/drafts/${draftId.value}/coach-pick`,
            {
                method: 'POST',

                body:
                    JSON.stringify({
                        draft_offer_id:
                            coachOffer.value.id,

                        event_team_coach_id:
                            selectedCoach.value
                                .event_team_coach_id,
                    }),
            }
        );

        draft.value =
            data.draft;

        coachOffer.value =
            null;

        selectedCoach.value =
            null;

        /*
         * Backend sollte jetzt:
         * phase = substitute_1
         */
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
| Error
|--------------------------------------------------------------------------
*/

function resetError() {
    error.value = null;
}
</script>

<template>
    <main
        class="min-h-screen bg-zinc-950 text-white"
    >
        <div
            class="mx-auto max-w-7xl px-6 py-8"
        >
            <!-- ERROR -->
            <div
                v-if="error"
                class="mb-6 flex items-start justify-between gap-4 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300"
            >
                <span>
                    {{ error }}
                </span>

                <button
                    type="button"
                    class="text-red-300 transition hover:text-white"
                    @click="
                        resetError
                    "
                >
                    ✕
                </button>
            </div>

            <!-- START SCREEN -->
            <section
                v-if="!draft"
                class="flex min-h-[85vh] items-center justify-center"
            >
                <div
                    class="w-full max-w-2xl text-center"
                >
                    <p
                        class="mb-4 text-xs font-semibold uppercase tracking-[0.35em] text-zinc-500"
                    >
                        Rainbow Six Siege
                    </p>

                    <h1
                        class="text-5xl font-bold tracking-tight sm:text-6xl"
                    >
                        Historical Draft
                    </h1>

                    <p
                        class="mx-auto mt-5 max-w-xl text-base leading-7 text-zinc-400"
                    >
                        Build your roster using players
                        from Rainbow Six esports history.
                        Choose a difficulty and start
                        your draft.
                    </p>

                    <div
                        class="mt-10"
                    >
                        <p
                            class="mb-4 text-sm font-medium text-zinc-400"
                        >
                            Select difficulty
                        </p>

                        <div
                            class="grid gap-3 sm:grid-cols-5"
                        >
                            <button
                                v-for="
                                    difficulty
                                    in difficulties
                                "
                                :key="
                                    difficulty
                                "
                                type="button"
                                class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-4 text-sm font-semibold capitalize transition hover:border-zinc-600 hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-40"
                                :disabled="
                                    loading
                                "
                                @click="
                                    startDraft(
                                        difficulty
                                    )
                                "
                            >
                                {{
                                    difficulty
                                }}
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="loading"
                        class="mt-8"
                    >
                        <div
                            class="mx-auto h-6 w-6 animate-spin rounded-full border-2 border-zinc-700 border-t-white"
                        ></div>

                        <p
                            class="mt-3 text-sm text-zinc-500"
                        >
                            Creating draft...
                        </p>
                    </div>
                </div>
            </section>

            <!-- ACTIVE DRAFT -->
            <template v-else>
                <DraftHeader
                    :draft="
                        draft
                    "
                />

                <div
                    class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]"
                >
                    <!-- TEAM ROLL -->
                    <TeamRoll
                        v-if="
                            rolling
                        "
                        :key="
                            rollCandidates
                                .map(
                                    item =>
                                        item
                                            .event_team_id
                                )
                                .join('-')
                        "
                        :candidates="
                            rollCandidates
                        "
                        @finished="
                            finishOfferRoll
                        "
                    />

                    <!-- ACTIVE OFFER -->
                    <TeamOffer
                        v-else-if="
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
                            loading ||
                            rolling
                        "
                        :rerolls-remaining="
                            draft
                                .rerolls_remaining
                        "
                        @select-player="
                            selectPlayer
                        "
                        @reroll="
                            reroll
                        "
                    />

                    <CoachOffer
                        v-else-if="
                            draft.phase === 'coach'
                            &&
                            coachOffer
                        "
                        :key="coachOffer.id"
                        :offer="coachOffer"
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

                    <!-- PLAYER DRAFT COMPLETE -->
                    <section
                        v-else-if="
                            draftFinished
                        "
                        class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-8"
                    >
                        <p
                            class="text-xs font-semibold uppercase tracking-[0.25em] text-zinc-500"
                        >
                            Player Draft
                        </p>

                        <h2
                            class="mt-3 text-3xl font-bold"
                        >
                            Roster complete
                        </h2>

                        <p
                            class="mt-3 max-w-xl text-zinc-400"
                        >
                            You have drafted
                            all five active
                            players.
                        </p>

                        <div
                            class="mt-8 rounded-xl border border-zinc-800 bg-zinc-950 p-5"
                        >
                            <p
                                class="text-sm text-zinc-400"
                            >
                                Next step:
                                coach and
                                substitutes.
                            </p>
                        </div>
                    </section>

                    <!-- FALLBACK LOADER -->
                    <section
                        v-else
                        class="flex min-h-[580px] items-center justify-center rounded-2xl border border-zinc-800 bg-zinc-900/50"
                    >
                        <div
                            class="text-center"
                        >
                            <div
                                class="mx-auto h-7 w-7 animate-spin rounded-full border-2 border-zinc-700 border-t-white"
                            ></div>

                            <p
                                class="mt-3 text-sm text-zinc-500"
                            >
                                Loading team...
                            </p>
                        </div>
                    </section>

                    <!-- ROSTER -->
                    <DraftRoster
                        :slots="slots"
                        :coach="draft.coach"
                        :selected-slot="selectedSlot"
                        :selected-player="selectedPlayer"
                        :loading="loading || rolling"
                        @select-slot="selectSlot"
                        @confirm="pickPlayer"
                    />
                </div>
            </template>
        </div>
    </main>
</template>