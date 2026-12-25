<script setup>
import RosterImage from './RosterImage.vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
} from 'vue';

const props = defineProps({
    candidates: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits([
    'finished',
]);

const ITEM_HEIGHT = 92;
const DURATION = 2800;

const reel = ref(null);

const started = ref(false);
const finished = ref(false);

let finishTimeout = null;

/*
 * Backend liefert:
 *
 * fake
 * fake
 * fake
 * winner
 *
 * Wir drehen das Array um.
 *
 * Dadurch liegt der Gewinner oben im Reel.
 * Die Liste startet weit oben außerhalb
 * des Fensters und bewegt sich nach UNTEN
 * bis zum Gewinner.
 */
const items = computed(() => {
    if (!props.candidates.length) {
        return [];
    }

    return [
        ...props.candidates,
    ].reverse();
});

const startOffset = computed(() => {
    return -(
        Math.max(
            0,
            items.value.length - 1
        ) * ITEM_HEIGHT
    );
});

async function start() {
    if (
        started.value ||
        !reel.value ||
        items.value.length === 0
    ) {
        return;
    }

    started.value = true;

    /*
     * Startposition ohne Animation setzen.
     */
    reel.value.style.transition = 'none';

    reel.value.style.transform =
        `translateY(${startOffset.value}px)`;

    await nextTick();

    /*
     * Browser muss die Startposition einmal
     * rendern, bevor die Transition beginnt.
     */
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            if (!reel.value) {
                return;
            }

            reel.value.style.transition =
                `transform ${DURATION}ms cubic-bezier(0.08, 0.72, 0.16, 1)`;

            /*
             * Gewinner befindet sich bei 0.
             * Dadurch rollt das Reel sichtbar
             * von oben nach unten.
             */
            reel.value.style.transform =
                'translateY(0px)';
        });
    });

    finishTimeout = setTimeout(() => {
        finished.value = true;

        setTimeout(() => {
            emit('finished');
        }, 500);
    }, DURATION);
}

onMounted(() => {
    start();
});

onBeforeUnmount(() => {
    if (finishTimeout) {
        clearTimeout(
            finishTimeout
        );
    }
});
</script>

<template>
    <section
        class="relative flex min-h-[580px] items-center justify-center overflow-hidden rounded-2xl border border-zinc-800 bg-zinc-900/60"
    >
        <!-- BACKGROUND -->
        <div
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(255,255,255,0.07),transparent_60%)]"
        />

        <div
            class="relative w-full max-w-3xl px-8"
        >
            <!-- HEADER -->
            <div class="text-center">
                <p
                    class="text-xs font-semibold uppercase tracking-[0.4em] text-zinc-500"
                >
                    R6 Esports Archive
                </p>

                <h2
                    class="mt-3 text-xl font-bold text-white"
                >
                    Rolling historical team...
                </h2>
            </div>

            <!-- ROULETTE WINDOW -->
            <div
                class="relative mx-auto mt-10 h-[276px] max-w-2xl overflow-hidden rounded-2xl border border-zinc-800 bg-zinc-950"
            >
                <!-- CENTER SELECTOR -->
                <div
                    class="pointer-events-none absolute left-0 right-0 top-[92px] z-20 h-[92px] border-y border-white/20 bg-white/[0.03]"
                />

                <!-- TOP FADE -->
                <div
                    class="pointer-events-none absolute inset-x-0 top-0 z-30 h-20 bg-gradient-to-b from-zinc-950 via-zinc-950/80 to-transparent"
                />

                <!-- BOTTOM FADE -->
                <div
                    class="pointer-events-none absolute inset-x-0 bottom-0 z-30 h-20 bg-gradient-to-t from-zinc-950 via-zinc-950/80 to-transparent"
                />

                <!-- REEL -->
                <div
                    ref="reel"
                    class="pt-[92px] will-change-transform"
                >
                    <div
                        v-for="team in items"
                        :key="
                            `${team.event_team_id}-${team.event}`
                        "
                        class="flex h-[92px] items-center justify-between border-b border-zinc-900 px-8"
                    >
                        <div>
                            <p
                                class="text-xl font-black text-white"
                            >
                                <RosterImage :src="team.logo_url" :name="team.team" logo class="mr-2 inline-flex size-8 align-middle" />
                                {{ team.team }}
                            </p>

                            <p
                                class="mt-1 text-xs text-zinc-500"
                            >
                                {{ team.event }}

                                <template
                                    v-if="team.year"
                                >
                                    · {{ team.year }}
                                </template>
                            </p>
                        </div>

                        <div class="text-right">
                            <p
                                class="text-[10px] uppercase tracking-wider text-zinc-600"
                            >
                                Rating
                            </p>

                            <p
                                class="text-xl font-black text-zinc-300"
                            >
                                {{
                                    team.rating
                                        ?? '-'
                                }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RESULT -->
            <Transition name="winner">
                <div
                    v-if="finished"
                    class="mt-8 text-center"
                >
                    <p
                        class="text-xs font-semibold uppercase tracking-[0.35em] text-emerald-400"
                    >
                        Team selected
                    </p>

                    <p
                        class="mt-2 text-3xl font-black text-white"
                    >
                        {{
                            props.candidates[
                                props.candidates.length - 1
                            ]?.team
                        }}
                    </p>
                </div>
            </Transition>
        </div>
    </section>
</template>

<style scoped>
.winner-enter-active {
    transition:
        opacity 0.35s ease,
        transform 0.45s
            cubic-bezier(
                0.34,
                1.56,
                0.64,
                1
            );
}

.winner-enter-from {
    opacity: 0;
    transform: scale(0.75);
}

.winner-enter-to {
    opacity: 1;
    transform: scale(1);
}
</style>