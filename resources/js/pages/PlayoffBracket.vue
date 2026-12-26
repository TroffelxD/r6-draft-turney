<script setup>
import { computed } from 'vue';
import { playoffRounds } from '../tournament';

const props = defineProps({ run: Object, year: Number });
const rounds = computed(() => playoffRounds(props.run));
</script>

<template>
    <section id="playoffs" class="mt-8 scroll-mt-5">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xl font-black">Playoffs</h2>
            <span class="text-sm text-zinc-400">{{ run.name }} · BO3 · Single elimination</span>
        </div>
        <div class="overflow-x-auto pb-3" tabindex="0" aria-label="Playoff bracket">
            <div class="flex min-w-[790px] gap-8">
                <div v-for="round in rounds" :key="round.stage" class="column flex min-w-0 flex-1 flex-col">
                    <h3 class="mb-2 text-xs font-bold uppercase tracking-widest text-zinc-400">{{ round.stage }}</h3>
                    <div v-for="game in round.games" :key="game.code" class="slot relative flex flex-1 items-center py-2">
                        <article class="w-full rounded-xl border bg-zinc-900 p-3" :class="game.current ? 'border-emerald-400' : 'border-zinc-800'">
                            <header class="mb-2 flex justify-between text-xs font-semibold" :class="game.current ? 'text-emerald-300' : 'text-zinc-400'">
                                <span>{{ game.code }}</span><span>{{ game.detail }} {{ game.label }}</span>
                            </header>
                            <div v-for="(row,i) in game.rows" :key="i" class="flex items-center gap-2 border-t border-zinc-800 py-2 text-sm">
                                <template v-if="row.id != null">
                                    <img v-if="run.teams[row.id].logo" :src="run.teams[row.id].logo" alt="" class="size-6 object-contain" @error="$event.target.hidden=true">
                                    <div class="min-w-0 flex-1">
                                        <div class="break-words font-bold" :class="row.id === game.winner ? 'text-emerald-300' : ''">{{ run.teams[row.id].name }}</div>
                                        <div class="text-xs text-zinc-400">{{ row.id === 0 ? 'Custom roster' : 'SI ' + year }}</div>
                                    </div>
                                </template>
                                <span v-else class="flex-1 text-zinc-400">{{ row.placeholder }}</span>
                                <strong class="tabular-nums" :class="row.id != null && game.winner === row.id ? 'text-emerald-300' : 'text-zinc-400'">{{ row.score }}</strong>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.column:not(:last-child) .slot::after,
.column:not(:first-child) .slot::before {
    content: "";
    position: absolute;
    width: 1rem;
    border-color: #52525b;
}
.column:not(:last-child) .slot::after {
    left: 100%;
    height: 50%;
    border-right-width: 1px;
}
.slot:nth-of-type(odd)::after { top: 50%; border-top-width: 1px; }
.slot:nth-of-type(even)::after { bottom: 50%; border-bottom-width: 1px; }
.column:not(:first-child) .slot::before { right: 100%; top: 50%; border-top-width: 1px; }
</style>
