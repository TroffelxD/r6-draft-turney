<script setup>
import RosterImage from './RosterImage.vue';
const props = defineProps({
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
});

const emit = defineEmits([
    'select-player',
    'confirm',
]);

function isSelected(player) {
    return (
        props.selectedPlayer
            ?.event_team_player_id
        ===
        player.event_team_player_id
    );
}

function ratingClass(rating) {
    if (
        rating === null ||
        rating === undefined
    ) {
        return 'text-zinc-500';
    }

    if (rating >= 95) {
        return 'text-emerald-400';
    }

    if (rating >= 85) {
        return 'text-green-300';
    }

    if (rating >= 75) {
        return 'text-yellow-300';
    }

    if (rating >= 65) {
        return 'text-orange-300';
    }

    return 'text-red-300';
}
</script>

<template>
    <section
        class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-6"
    >
        <!-- HEADER -->
        <div
            class="mb-7 flex items-start justify-between gap-6"
        >
            <div>
                <p
                    class="text-xs font-semibold uppercase tracking-[0.25em] text-zinc-500"
                >
                    {{
                        offer.phase === 'substitute_1'
                            ? 'Substitute 1'
                            : 'Substitute 2'
                    }}
                </p>

                <h2
                    class="mt-2 text-4xl font-black tracking-tight"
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
                    Bench Slot
                </p>

                <p
                    class="mt-1 font-bold"
                >
                    {{
                        offer.phase === 'substitute_1'
                            ? '1 / 2'
                            : '2 / 2'
                    }}
                </p>
            </div>
        </div>

        <!-- PLAYERS -->
        <div
            class="grid gap-3 md:grid-cols-2"
        >
            <button
                v-for="(player, index) in offer.players"
                :key="player.event_team_player_id"
                type="button"
                class="sub-pop rounded-2xl border p-5 text-left transition"
                :class="
                    isSelected(player)
                        ? 'border-white bg-zinc-800 ring-1 ring-white/20'
                        : 'border-zinc-800 bg-zinc-900 hover:border-zinc-600 hover:bg-zinc-800/70'
                "
                :style="{
                    animationDelay:
                        `${index * 130}ms`
                }"
                :disabled="loading"
                @click="
                    emit(
                        'select-player',
                        player
                    )
                "
            >
                <div
                    class="flex items-start justify-between gap-5"
                >
                    <div>
                        <div
                            class="flex flex-wrap items-center gap-2"
                        >
                            <h3
                                class="text-xl font-black"
                            >
                                <RosterImage :src="player.portrait_url" :name="player.nickname" class="mb-3 flex h-28 w-full" />
                                {{ player.nickname }}
                            </h3>

                            <span
                                v-if="isSelected(player)"
                                class="rounded-full bg-white px-2 py-1 text-[9px] font-black uppercase tracking-wide text-black"
                            >
                                Selected
                            </span>
                        </div>

                        <p
                            class="mt-2 text-xs capitalize text-zinc-500"
                        >
                            Historical:
                            {{
                                player.historical_status
                                    ?? 'unknown'
                            }}
                        </p>

                        <p
                            v-if="
                                player.historical_role?.primary
                            "
                            class="mt-1 text-xs text-zinc-500"
                        >
                            {{
                                player.historical_role.primary
                            }}

                            <template
                                v-if="
                                    player.historical_role
                                        ?.secondary
                                "
                            >
                                /
                                {{
                                    player.historical_role
                                        .secondary
                                }}
                            </template>
                        </p>
                    </div>

                    <div class="text-right">
                        <p
                            class="text-[10px] uppercase tracking-wider text-zinc-500"
                        >
                            Overall
                        </p>

                        <p
                            class="mt-1 text-3xl font-black"
                            :class="
                                ratingClass(
                                    player.overall_rating
                                )
                            "
                        >
                            {{
                                player.overall_rating
                                    ?? '-'
                            }}
                        </p>
                    </div>
                </div>

                <!-- RATINGS -->
                <div
                    class="mt-5 grid grid-cols-4 gap-2"
                >
                    <div
                        class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-2"
                    >
                        <p
                            class="text-[9px] uppercase text-zinc-500"
                        >
                            Entry
                        </p>

                        <p
                            class="mt-1 font-bold"
                            :class="
                                ratingClass(
                                    player.ratings?.entry
                                )
                            "
                        >
                            {{
                                player.ratings?.entry
                                    ?? '-'
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-2"
                    >
                        <p
                            class="text-[9px] uppercase text-zinc-500"
                        >
                            Flex
                        </p>

                        <p
                            class="mt-1 font-bold"
                            :class="
                                ratingClass(
                                    player.ratings?.flex
                                )
                            "
                        >
                            {{
                                player.ratings?.flex
                                    ?? '-'
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-2"
                    >
                        <p
                            class="text-[9px] uppercase text-zinc-500"
                        >
                            Support
                        </p>

                        <p
                            class="mt-1 font-bold"
                            :class="
                                ratingClass(
                                    player.ratings?.support
                                )
                            "
                        >
                            {{
                                player.ratings?.support
                                    ?? '-'
                            }}
                        </p>
                    </div>

                    <div
                        class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-2"
                    >
                        <p
                            class="text-[9px] uppercase text-zinc-500"
                        >
                            IGL
                        </p>

                        <p
                            class="mt-1 font-bold"
                            :class="
                                ratingClass(
                                    player.ratings?.igl
                                )
                            "
                        >
                            {{
                                player.ratings?.igl
                                    ?? '-'
                            }}
                        </p>
                    </div>
                </div>
            </button>
        </div>

        <!-- CONFIRM -->
        <button
            type="button"
            class="mt-6 w-full rounded-xl px-5 py-4 font-black transition"
            :class="
                selectedPlayer && !loading
                    ? 'bg-white text-black hover:bg-zinc-200'
                    : 'cursor-not-allowed bg-zinc-800 text-zinc-600'
            "
            :disabled="
                !selectedPlayer ||
                loading
            "
            @click="
                emit('confirm')
            "
        >
            <span v-if="loading">
                Drafting Substitute...
            </span>

            <span v-else-if="selectedPlayer">
                Draft {{ selectedPlayer.nickname }}
            </span>

            <span v-else>
                Select Substitute
            </span>
        </button>
    </section>
</template>

<style scoped>
.sub-pop {
    opacity: 0;

    animation:
        sub-pop
        0.5s
        cubic-bezier(
            0.34,
            1.56,
            0.64,
            1
        )
        forwards;
}

@keyframes sub-pop {
    0% {
        opacity: 0;

        transform:
            translateY(25px)
            scale(0.9);

        filter: blur(7px);
    }

    70% {
        opacity: 1;

        transform:
            translateY(-2px)
            scale(1.01);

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