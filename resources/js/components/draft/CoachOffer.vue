<script setup>
import RosterImage from './RosterImage.vue';
const props = defineProps({
    offer: {
        type: Object,
        required: true,
    },

    selectedCoach: {
        type: Object,
        default: null,
    },

    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits([
    'select-coach',
    'confirm',
]);

function isSelected(coach) {
    return (
        props.selectedCoach
            ?.event_team_coach_id
        ===
        coach.event_team_coach_id
    );
}
</script>

<template>
    <section
        class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-6"
    >
        <!-- HEADER -->
        <div
            class="mb-8 flex items-start justify-between gap-6"
        >
            <div>
                <p
                    class="text-xs font-semibold uppercase tracking-[0.25em] text-zinc-500"
                >
                    Coach Draft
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
                    Phase
                </p>

                <p
                    class="mt-1 font-bold text-white"
                >
                    Coach
                </p>
            </div>
        </div>

        <!-- COACHES -->
        <div class="space-y-4">
            <button
                v-for="(coach, index) in offer.coaches"
                :key="coach.event_team_coach_id"
                type="button"
                class="coach-pop w-full rounded-2xl border p-5 text-left transition-all"
                :class="
                    isSelected(coach)
                        ? 'border-white bg-zinc-800 ring-1 ring-white/20'
                        : 'border-zinc-800 bg-zinc-900 hover:border-zinc-600 hover:bg-zinc-800/70'
                "
                :style="{
                    animationDelay:
                        `${index * 160}ms`
                }"
                :disabled="loading"
                @click="
                    emit(
                        'select-coach',
                        coach
                    )
                "
            >
                <div
                    class="flex items-start justify-between gap-6"
                >
                    <div>
                        <div
                            class="flex items-center gap-3"
                        >
                            <h3
                                class="text-2xl font-black"
                            >
                                <RosterImage :src="coach.portrait_url" :name="coach.nickname" class="mr-2 inline-flex size-16 align-middle" />
                                {{ coach.nickname }}
                            </h3>

                            <span
                                v-if="isSelected(coach)"
                                class="rounded-full bg-white px-2 py-1 text-[10px] font-bold uppercase text-black"
                            >
                                Selected
                            </span>
                        </div>

                        <p
                            class="mt-2 text-sm capitalize text-zinc-500"
                        >
                            {{ coach.role ?? 'Coach' }}
                            <span v-if="coach.active_from && coach.active_until" class="block text-xs normal-case text-zinc-400">
                                {{ coach.active_from }} – {{ coach.active_until }}
                            </span>
                        </p>
                    </div>

                    <div
                        v-if="coach.overall_rating !== null"
                        class="text-right"
                    >
                        <p
                            class="text-[10px] uppercase tracking-wider text-zinc-500"
                        >
                            Overall
                        </p>

                        <p
                            class="mt-1 text-3xl font-black"
                        >
                            {{ coach.overall_rating }}
                        </p>
                    </div>
                </div>

                <!-- RATINGS -->
                <div
                    v-if="
                        coach.ratings?.strategy !== null ||
                        coach.ratings?.adaptability !== null ||
                        coach.ratings?.map_pool !== null
                    "
                    class="mt-6 grid grid-cols-3 gap-3"
                >
                    <div
                        class="rounded-xl border border-zinc-800 bg-zinc-950 p-3"
                    >
                        <p
                            class="text-[10px] uppercase text-zinc-500"
                        >
                            Strategy
                        </p>

                        <p
                            class="mt-1 text-xl font-bold"
                        >
                            {{ coach.ratings?.strategy ?? '-' }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl border border-zinc-800 bg-zinc-950 p-3"
                    >
                        <p
                            class="text-[10px] uppercase text-zinc-500"
                        >
                            Adaptability
                        </p>

                        <p
                            class="mt-1 text-xl font-bold"
                        >
                            {{ coach.ratings?.adaptability ?? '-' }}
                        </p>
                    </div>

                    <div
                        class="rounded-xl border border-zinc-800 bg-zinc-950 p-3"
                    >
                        <p
                            class="text-[10px] uppercase text-zinc-500"
                        >
                            Map Pool
                        </p>

                        <p
                            class="mt-1 text-xl font-bold"
                        >
                            {{ coach.ratings?.map_pool ?? '-' }}
                        </p>
                    </div>
                </div>
            </button>
        </div>

        <!-- NO COACH -->
        <div
            v-if="offer.coaches.length === 0"
            class="rounded-xl border border-red-500/20 bg-red-500/5 p-5 text-sm text-red-300"
        >
            No coach found for this historical team.
        </div>

        <!-- CONFIRM -->
        <button
            type="button"
            class="mt-6 w-full rounded-xl px-5 py-4 font-bold transition"
            :class="
                selectedCoach && !loading
                    ? 'bg-white text-black hover:bg-zinc-200'
                    : 'cursor-not-allowed bg-zinc-800 text-zinc-600'
            "
            :disabled="
                !selectedCoach ||
                loading
            "
            @click="
                emit('confirm')
            "
        >
            <span v-if="loading">
                Drafting Coach...
            </span>

            <span v-else-if="selectedCoach">
                Draft {{ selectedCoach.nickname }}
            </span>

            <span v-else>
                Select Coach
            </span>
        </button>
    </section>
</template>

<style scoped>
.coach-pop {
    opacity: 0;

    animation:
        coach-pop
        0.5s
        cubic-bezier(
            0.34,
            1.56,
            0.64,
            1
        )
        forwards;
}

@keyframes coach-pop {
    from {
        opacity: 0;
        transform:
            translateY(25px)
            scale(0.92);
        filter: blur(8px);
    }

    to {
        opacity: 1;
        transform:
            translateY(0)
            scale(1);
        filter: blur(0);
    }
}
</style>