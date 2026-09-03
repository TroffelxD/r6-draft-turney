<script setup>
import PlayerCard from './PlayerCard.vue';

defineProps({
    offer: {
        type: Object,
        required: true,
    },

    selectedPlayer: {
        type: Object,
        default: null,
    },

    loading: {
        type: Boolean,
        default: false,
    },

    rerollsRemaining: {
        type: Number,
        required: true,
    },
});

defineEmits([
    'select-player',
    'reroll',
]);
</script>

<template>
    <section
        class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-6"
    >
        <div
            class="mb-6 flex items-start justify-between gap-4"
        >
            <div>
                <p
                    class="text-xs font-semibold uppercase tracking-[0.2em] text-zinc-500"
                >
                    Current offer
                </p>

                <h2
                    class="mt-2 text-3xl font-bold"
                >
                    {{ offer.team.name }}
                </h2>

                <p
                    class="mt-1 text-zinc-400"
                >
                    {{ offer.event.name }}
                    ·
                    {{ offer.event.year }}
                </p>
            </div>

            <div class="text-right">
                <p
                    class="text-xs uppercase text-zinc-500"
                >
                    Team rating
                </p>

                <p
                    class="text-3xl font-bold"
                >
                    {{ offer.team_rating ?? '-' }}
                </p>
            </div>
        </div>

        <div
            class="grid gap-3 md:grid-cols-2"
        >
            <PlayerCard
                v-for="player in offer.players"
                :key="player.event_team_player_id"
                :player="player"
                :selected="
                    selectedPlayer
                        ?.event_team_player_id
                    ===
                    player.event_team_player_id
                "
                @select="
                    $emit(
                        'select-player',
                        $event
                    )
                "
            />
        </div>

        <button
            type="button"
            class="mt-6 w-full rounded-xl border border-zinc-700 px-5 py-3 font-semibold transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-40"
            :disabled="
                loading ||
                rerollsRemaining <= 0
            "
            @click="$emit('reroll')"
        >
            Reroll Team
            ({{ rerollsRemaining }} left)
        </button>
    </section>
</template>