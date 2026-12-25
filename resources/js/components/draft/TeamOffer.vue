<script setup>
import RosterImage from './RosterImage.vue';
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
        <!-- TEAM HEADER -->
        <div
            class="mb-7 flex items-start justify-between gap-5"
        >
            <div>
                <p
                    class="text-xs font-semibold uppercase tracking-[0.25em] text-zinc-500"
                >
                    Current Offer
                </p>

                <h2
                    class="mt-2 text-4xl font-black tracking-tight text-white"
                >
                    <RosterImage :src="offer.team.logo_url" :name="offer.team.name" logo class="mr-3 inline-flex size-12 align-middle" />
                    {{ offer.team.name }}
                </h2>

                <p
                    class="mt-2 text-sm text-zinc-400"
                >
                    {{ offer.event.name }}
                    ·
                    {{ offer.event.year }}
                </p>
            </div>

            <div
                class="rounded-xl border border-zinc-800 bg-zinc-950 px-5 py-3 text-right"
            >
                <p
                    class="text-[10px] uppercase tracking-wider text-zinc-500"
                >
                    Team Rating
                </p>

                <p
                    class="mt-1 text-3xl font-black text-white"
                >
                    {{
                        offer.team_rating
                            ?? '-'
                    }}
                </p>
            </div>
        </div>

        <!-- PLAYERS -->
        <div
            class="grid gap-3 md:grid-cols-2"
        >
            <div
                v-for="(player, index) in offer.players"
                :key="
                    player.event_team_player_id
                "
                class="player-pop"
                :style="{
                    animationDelay:
                        `${index * 140}ms`
                }"
            >
                <PlayerCard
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
        </div>

        <!-- REROLL -->
        <button
            type="button"
            class="mt-6 w-full rounded-xl border border-zinc-700 bg-zinc-950 px-5 py-3.5 font-bold text-white transition hover:border-zinc-500 hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-30"
            :disabled="
                loading ||
                rerollsRemaining <= 0
            "
            @click="$emit('reroll')"
        >
            Reroll Team

            <span
                class="ml-2 text-zinc-500"
            >
                {{ rerollsRemaining }} left
            </span>
        </button>
    </section>
</template>

<style scoped>
.player-pop {
    opacity: 0;

    animation:
        player-pop
        0.5s
        cubic-bezier(
            0.34,
            1.56,
            0.64,
            1
        )
        forwards;
}

@keyframes player-pop {
    0% {
        opacity: 0;
        transform:
            translateY(24px)
            scale(0.88);
        filter: blur(8px);
    }

    70% {
        opacity: 1;
        transform:
            translateY(-3px)
            scale(1.02);
        filter: blur(0);
    }

    100% {
        opacity: 1;
        transform:
            translateY(0)
            scale(1);
        filter: blur(0);
    }
}
</style>