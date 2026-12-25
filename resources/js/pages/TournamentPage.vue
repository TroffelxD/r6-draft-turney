<script setup>
import { computed, ref, watch } from 'vue';
import LiveMatch from './LiveMatch.vue';
import { createLive } from '../liveMatch';
import { advance, lineup, standings, start, veto } from '../tournament';

const props = defineProps({ draftId: String });
const data = ref(null);
const selected = ref(0);
const run = ref(null);
const error = ref('');
const warning = ref('');
const key = 'r6:tournament:v1:' + props.draftId;
const match = computed(() => run.value?.queue[0]);
const opponent = computed(() => run.value?.teams[match.value?.b]);
const ready = computed(() => match.value?.pool.length === (run.value?.playoff ? 3 : 1));
const results = computed(() => run.value.history.filter(m => m.a === 0));
const previous = computed(() => results.value.at(-1));

function begin() {
    const event = data.value.events.find(e => e.name === run.value.name);
    const rival = event?.teams.find(t => t.name === opponent.value.name) ?? opponent.value;
    match.value.live = createLive(match.value.pool, data.value.players, rival, run.value.teams[0].strengths);
}
async function load() {
    try {
        const response = await fetch('/api/drafts/' + encodeURIComponent(props.draftId) + '/tournament', {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error();
        data.value = await response.json();
        if (!data.value.events.length) throw new Error();
    } catch {
        error.value = 'Could not load this lineup. Check the connection and make sure the draft is complete.';
        return;
    }
    try {
        run.value = JSON.parse(localStorage.getItem(key));
    } catch {
        warning.value = 'Saved tournament unavailable.';
    }
}
watch(run, value => {
    try {
        if (value) localStorage.setItem(key, JSON.stringify(value));
        else localStorage.removeItem(key);
    } catch {
        warning.value = 'Browser storage unavailable. Keep this tab open to retain progress.';
    }
}, { deep: true });
function reset() {
    if (run.value.champion !== null || window.confirm('Leave this tournament and clear its results?')) run.value = null;
}
load();
</script>

<template>
    <main class="min-h-screen bg-zinc-950 text-white">
        <div class="mx-auto max-w-6xl px-5 py-10">
            <header class="mb-8 flex items-center justify-between border-b border-zinc-800 pb-5">
                <strong class="text-xs tracking-[.25em] text-emerald-400">R6 / TOURNAMENT</strong>
                <a class="text-sm text-zinc-300 hover:text-white" href="/draft">New draft ↗</a>
            </header>
            <p v-if="warning" class="text-amber-300">{{ warning }}</p>
            <p v-if="error" role="alert">{{ error }}</p>
            <p v-else-if="!data">Loading lineup…</p>
            <section v-else-if="!run" class="mx-auto max-w-2xl py-8">
                <h1 class="text-4xl font-black">Choose your tournament</h1>
                <p class="my-5 text-zinc-400">Join the historical field as an extra team. Each group plays a BO1 round robin. The top two advance to single-elimination BO3 playoffs.</p>
                <select v-model="selected" aria-label="Tournament" class="w-full rounded-xl border border-zinc-700 bg-zinc-900 p-4">
                    <option v-for="(event,i) in data.events" :key="event.id" :value="i">{{ event.year }} · {{ event.name }} ({{ event.teams.length }} opponents)</option>
                </select>
                <div class="my-6 rounded-2xl bg-zinc-900 p-6">
                    <h2 class="mb-4 font-bold text-emerald-400">Your draft · {{ lineup(data).rating }} OVR</h2>
                    <div v-for="p in data.players" :key="p.name" class="flex justify-between border-t border-zinc-800 py-3">
                        <span>{{ p.name }}</span><span class="uppercase text-zinc-400">{{ p.role }} · {{ p.fit }}</span>
                    </div>
                    <p class="pt-3">Coach · {{ data.coach.name }}</p>
                </div>
                <button class="w-full rounded-xl bg-emerald-400 p-4 font-black text-black hover:bg-emerald-300" @click="run = start(data.events[selected], lineup(data))">Start tournament →</button>
            </section>
            <template v-else>
                <h1 class="mb-6 text-3xl font-black">{{ run.name }}</h1>
                <section class="rounded-3xl border border-emerald-500/25 bg-emerald-500/5 p-6" aria-live="polite">
                    <p v-if="previous" class="mb-5 text-sm text-zinc-300">
                        {{ previous.stage }} · {{ previous.winner === 0 ? 'Win' : 'Loss' }} vs {{ run.teams[previous.b].name }} ·
                        <span v-for="score in previous.scores" :key="score.map" class="mr-3">{{ score.map }} {{ score.left }}–{{ score.right }}</span>
                    </p>
                    <LiveMatch v-if="match?.live" :game="match.live" :opponent="opponent.name" @finish="advance(run, match.live.scores)" />
                    <template v-else-if="match">
                        <p class="text-xs font-bold uppercase tracking-widest text-emerald-400">{{ match.stage }} · {{ run.playoff ? 'BO3' : 'BO1' }}</p>
                        <h2 class="my-4 flex flex-wrap items-center gap-3 text-2xl font-black">
                            Your draft <span class="text-zinc-500">vs</span>
                            <img v-if="opponent.logo" :src="opponent.logo" alt="" class="size-10 object-contain" @error="$event.target.hidden = true">
                            {{ opponent.name }}
                        </h2>
                        <p class="text-zinc-400">{{ ready ? 'Map pool locked' : 'Ban a map. Your opponent will ban one in return.' }} · Simulated strength (you / opponent)</p>
                        <div class="my-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <button v-for="map in match.pool" :key="map" :disabled="ready" class="rounded-xl border border-zinc-700 bg-zinc-900 p-4 text-left enabled:hover:border-red-400" @click="veto(run,map)">
                                <strong>{{ map }}</strong>
                                <div class="mt-2 text-sm tabular-nums"><span class="text-emerald-400">{{ run.teams[0].strengths[map] }}</span> / {{ opponent.strengths[map] }}</div>
                            </button>
                        </div>
                        <p v-for="(pair,i) in match.bans" :key="i" class="text-sm text-zinc-400">You banned {{ pair[0] }} · Opponent banned {{ pair[1] }}</p>
                        <button v-if="ready" class="mt-5 rounded-xl bg-emerald-400 px-6 py-3 font-black text-black" @click="begin">Start live match →</button>
                    </template>
                    <template v-else>
                        <h2 class="text-3xl font-black text-emerald-400">{{ run.champion === 0 ? 'You won the tournament!' : 'Champion · ' + run.teams[run.champion].name }}</h2>
                        <p class="mt-3">Your record · {{ results.filter(m => m.winner === 0).length }} wins / {{ results.filter(m => m.winner !== 0).length }} losses</p>
                    </template>
                </section>
                <div class="mt-8 grid gap-6 md:grid-cols-2">
                    <section v-for="(group,i) in run.groups" :key="i">
                        <h2 class="mb-3 font-black">Group {{ 'ABCD'[i] }}</h2>
                        <table class="w-full text-right text-sm tabular-nums">
                            <thead class="text-zinc-400"><tr><th class="text-left">Team</th><th>W</th><th>L</th><th>Round ±</th></tr></thead>
                            <tbody>
                                <tr v-for="(id,rank) in standings(run,group)" :key="id" class="border-t border-zinc-800" :class="{'text-emerald-400':id===0,'bg-zinc-900':rank<2}">
                                    <td class="py-2 text-left">{{ rank+1 }} · {{ run.teams[id].name }}</td>
                                    <td>{{ run.teams[id].wins }}</td><td>{{ run.teams[id].losses }}</td><td>{{ run.teams[id].diff }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                </div>
                <p class="my-4 text-xs text-zinc-400">Top two qualify · Tiebreaks by round difference, then initial draw order.</p>
                <h2 class="my-5 text-xl font-black">Match results</h2>
                <div v-for="(m,i) in [...run.history].reverse()" :key="i" class="border-t border-zinc-800 py-3 text-sm sm:flex sm:justify-between">
                    <p><span class="mr-3 text-zinc-400">{{ m.stage }}</span>
                        <span :class="{'text-emerald-400':m.winner===m.a}">{{ run.teams[m.a].name }}</span> vs
                        <span :class="{'text-emerald-400':m.winner===m.b}">{{ run.teams[m.b].name }}</span>
                    </p>
                    <p><span v-for="score in m.scores" :key="score.map" class="ml-2">{{ score.map }} {{ score.left }}–{{ score.right }}</span></p>
                </div>
                <button class="my-6 rounded-xl border border-zinc-700 px-5 py-3" @click="reset">Choose another tournament</button>
            </template>
        </div>
    </main>
</template>
