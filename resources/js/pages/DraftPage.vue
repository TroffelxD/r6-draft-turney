<script setup>
import { computed, onMounted, ref } from 'vue';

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

    const data = await response.json();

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

        await Promise.all([
            loadOffer(),
            loadSlots(),
        ]);
    } catch (exception) {
        error.value = exception.message;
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

    /*
     * Wenn nur ein passender freier Slot
     * existiert, können wir ihn automatisch
     * auswählen.
     */
    const eligibleRoleSlugs =
        player.eligible_roles.map(
            role => role.slug
        );

    const possibleSlots =
        slots.value.filter(slot => {
            return (
                !slot.filled &&
                eligibleRoleSlugs.includes(
                    slot.role.slug
                )
            );
        });

    if (possibleSlots.length === 1) {
        selectedSlot.value =
            possibleSlots[0];
    } else {
        selectedSlot.value = null;
    }
}

function selectSlot(slot) {
    if (slot.filled) {
        return;
    }

    selectedSlot.value = slot;
}

async function pickPlayer() {
    if (
        !selectedPlayer.value ||
        !selectedSlot.value
    ) {
        error.value =
            'Please select a player and a roster slot.';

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
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    startDraft('normal');
});
</script>

<template>
    <main
        class="min-h-screen bg-zinc-950 text-white"
    >
        <div
            class="mx-auto max-w-7xl px-6 py-8"
        >
            <DraftHeader
                v-if="draft"
                :draft="draft"
            />

            <div
                v-if="error"
                class="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300"
            >
                {{ error }}
            </div>

            <div
                v-if="!draft"
                class="flex min-h-[500px] items-center justify-center"
            >
                <button
                    class="rounded-xl bg-white px-6 py-3 font-semibold text-black transition hover:bg-zinc-200"
                    :disabled="loading"
                    @click="startDraft('normal')"
                >
                    Start Draft
                </button>
            </div>

            <div
                v-else
                class="grid gap-6 lg:grid-cols-[1fr_340px]"
            >
                <TeamOffer
                    v-if="offer"
                    :offer="offer"
                    :selected-player="selectedPlayer"
                    :loading="loading"
                    :rerolls-remaining="
                        draft.rerolls_remaining
                    "
                    @select-player="selectPlayer"
                    @reroll="reroll"
                />

                <div
                    v-else-if="draftFinished"
                    class="rounded-2xl border border-zinc-800 bg-zinc-900 p-8"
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
                        class="mt-2 text-zinc-400"
                    >
                        All five active-player
                        positions have been filled.
                    </p>
                </div>

                <DraftRoster
                    :slots="slots"
                    :selected-slot="selectedSlot"
                    :selected-player="selectedPlayer"
                    :loading="loading"
                    @select-slot="selectSlot"
                    @confirm="pickPlayer"
                />
            </div>
        </div>
    </main>
</template>