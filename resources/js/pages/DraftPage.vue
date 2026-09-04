<script setup>
import { computed, ref } from 'vue';

import DraftHeader from '../components/draft/DraftHeader.vue';
import TeamOffer from '../components/draft/TeamOffer.vue';
import DraftRoster from '../components/draft/DraftRoster.vue';

const draft = ref(null);
const offer = ref(null);
const slots = ref([]);

const loading = ref(false);
const error = ref(null);

const draftId = ref(null);

const selectedPlayer = ref(null);
const selectedSlot = ref(null);

const difficulties = [
    'easy',
    'normal',
    'hard',
    'expert',
    'legend',
];

const draftFinished = computed(() => {
    return draft.value?.status === 'players_complete';
});

async function request(url, options = {}) {
    const response = await fetch(url, {
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...options.headers,
        },

        ...options,
    });

    let data = null;

    try {
        data = await response.json();
    } catch {
        data = {
            message: 'Invalid server response.',
        };
    }

    if (!response.ok) {
        throw new Error(
            data.message ?? 'Something went wrong.'
        );
    }

    return data;
}

async function startDraft(difficulty = 'normal') {
    loading.value = true;
    error.value = null;

    try {
        const data = await request('/api/drafts', {
            method: 'POST',

            body: JSON.stringify({
                difficulty,
            }),
        });

        draft.value = data.draft;
        draftId.value = data.draft.id;

        selectedPlayer.value = null;
        selectedSlot.value = null;

        await Promise.all([
            loadOffer(),
            loadSlots(),
        ]);
    } catch (exception) {
        error.value = exception.message;

        console.error(
            'Failed to start draft:',
            exception
        );
    } finally {
        loading.value = false;
    }
}

async function loadOffer() {
    if (!draftId.value) {
        return;
    }

    const data = await request(
        `/api/drafts/${draftId.value}/offer`
    );

    draft.value = data.draft;
    offer.value = data.offer;
}

async function loadSlots() {
    if (!draftId.value) {
        return;
    }

    const data = await request(
        `/api/drafts/${draftId.value}/slots`
    );

    draft.value = data.draft;
    slots.value = data.slots;
}

function selectPlayer(player) {
    selectedPlayer.value = player;
    selectedSlot.value = null;

    if (!player?.eligible_roles) {
        return;
    }

    const eligibleRoleSlugs =
        player.eligible_roles.map(
            role => role.slug
        );

    const possibleSlots =
        slots.value.filter(slot => {
            return (
                !slot.filled &&
                slot.role &&
                eligibleRoleSlugs.includes(
                    slot.role.slug
                )
            );
        });

    if (possibleSlots.length === 1) {
        selectedSlot.value =
            possibleSlots[0];
    }
}

function selectSlot(slot) {
    if (slot.filled) {
        return;
    }

    selectedSlot.value = slot;
}

async function pickPlayer() {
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

    loading.value = true;
    error.value = null;

    try {
        const data = await request(
            `/api/drafts/${draftId.value}/pick`,
            {
                method: 'POST',

                body: JSON.stringify({
                    event_team_player_id:
                        selectedPlayer.value
                            .event_team_player_id,

                    draft_slot_id:
                        selectedSlot.value.id,
                }),
            }
        );

        draft.value = data.draft;

        selectedPlayer.value = null;
        selectedSlot.value = null;

        await loadSlots();

        if (
            draft.value.status === 'active'
        ) {
            await loadOffer();
        } else {
            offer.value = null;
        }
    } catch (exception) {
        error.value = exception.message;

        console.error(
            'Failed to draft player:',
            exception
        );
    } finally {
        loading.value = false;
    }
}

async function reroll() {
    if (!draftId.value) {
        return;
    }

    loading.value = true;
    error.value = null;

    try {
        const data = await request(
            `/api/drafts/${draftId.value}/reroll`,
            {
                method: 'POST',
            }
        );

        draft.value = data.draft;
        offer.value = data.offer;

        selectedPlayer.value = null;
        selectedSlot.value = null;
    } catch (exception) {
        error.value = exception.message;

        console.error(
            'Failed to reroll:',
            exception
        );
    } finally {
        loading.value = false;
    }
}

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
                    @click="resetError"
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
                        Choose a difficulty and start your
                        draft.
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
                                v-for="difficulty in difficulties"
                                :key="difficulty"
                                type="button"
                                class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-4 text-sm font-semibold capitalize transition hover:border-zinc-600 hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-40"
                                :disabled="loading"
                                @click="
                                    startDraft(
                                        difficulty
                                    )
                                "
                            >
                                {{ difficulty }}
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
                    :draft="draft"
                />

                <div
                    class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]"
                >
                    <!-- OFFER -->
                    <TeamOffer
                        v-if="offer"
                        :offer="offer"
                        :selected-player="
                            selectedPlayer
                        "
                        :loading="loading"
                        :rerolls-remaining="
                            draft.rerolls_remaining
                        "
                        @select-player="
                            selectPlayer
                        "
                        @reroll="reroll"
                    />

                    <!-- COMPLETED -->
                    <section
                        v-else-if="draftFinished"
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
                            You have drafted all five
                            active players.
                        </p>

                        <div
                            class="mt-8 rounded-xl border border-zinc-800 bg-zinc-950 p-5"
                        >
                            <p
                                class="text-sm text-zinc-400"
                            >
                                Next step:
                                coach and substitutes.
                            </p>
                        </div>
                    </section>

                    <!-- LOADING OFFER -->
                    <section
                        v-else
                        class="flex min-h-[500px] items-center justify-center rounded-2xl border border-zinc-800 bg-zinc-900/50"
                    >
                        <div class="text-center">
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
                        :selected-slot="
                            selectedSlot
                        "
                        :selected-player="
                            selectedPlayer
                        "
                        :loading="loading"
                        @select-slot="
                            selectSlot
                        "
                        @confirm="
                            pickPlayer
                        "
                    />
                </div>
            </template>
        </div>
    </main>
</template>