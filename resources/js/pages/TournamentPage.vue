<script setup>
import { computed, ref, watch } from 'vue';
import SiBoard from './SiBoard.vue';
import { groupsByYear } from '../sixInvitational';
import PlayoffBracket from './PlayoffBracket.vue';
import LiveMatch from './LiveMatch.vue';
import { kits, assignments, swap } from '../operators';
import { strategies, explanations } from '../tactics';
import { beginLive } from '../liveMatch';
import { refreshStrengths, advance, lineup, standings, start, veto, maps, seriesSize, vetoStep } from '../tournament';

const props = defineProps({ draftId: String });
const data = ref(null);
const selected = ref(0);
const place = ref(0);
const field = computed(() => groupsByYear[data.value.events[selected.value].year]);
const dialog = ref(null);
const inspected = ref(null);
function inspect(id) {
    inspected.value = id === 0 ? null : edition.value.teams.find(t=>t.name===run.value.teams[id].name);
    dialog.value.showModal();
}
const edition = computed(() => data.value.events.find(e => e.name === run.value.name));
function origin(person) {
    const source = person.origin;
    if (!source) return '';
    const year = source.event.includes(String(source.year)) ? '' : ' · ' + source.year;
    return source.team + ' · ' + source.event + year;
}
const run = ref(null);
const error = ref('');
const warning = ref('');
const key = 'r6:tournament:v1:' + props.draftId;
const match = computed(() => run.value?.queue[0]);
const opponent = computed(() => run.value?.teams[match.value?.b]);
const choice = ref(null);
function setStrategy(type,value) {
    match.value.strategy ??= ['Adaptive','Adaptive'];
    match.value.strategy[type]=value;
}
function selectOperator(type,index,name) {
    match.value.loadout ??= kits.map((_,s)=>assignments(data.value.players,s));
    swap(match.value.loadout[type],index,name);
}
function operator(type,index) {
    return (match.value.loadout?.[type] ?? assignments(data.value.players,type))[index];
}
const step = computed(() => vetoStep(run.value));
const ready = computed(() => step.value === 'Locked');
function status(map) {
    const m = match.value;
    const ban = m.bans.find(pair => pair.includes(map));
    if (ban) return ban[0] === map ? 'Your ban' : 'Rival ban';
    if (m.picks?.includes(map)) return m.picks.indexOf(map) % 2 === 0 ? 'Your pick' : 'Rival pick';
    if (ready.value) return 'Decider';
    return '';
}
function confirmChoice() {
    veto(run.value, choice.value);
    choice.value = null;
}
const results = computed(() => run.value.history.filter(m => m.a === 0));
const previous = computed(() => results.value.at(-1));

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
        const saved = JSON.parse(localStorage.getItem(key));
        if (saved && data.value.events.some(e => e.name === saved.name)) {
            refreshStrengths(saved, data.value);
            run.value = saved;
        }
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
    choice.value = null;
    if (run.value.champion !== null || window.confirm('Leave this tournament and clear its results?')) run.value = null;
}
load();
</script>

<template>
    <main class="min-h-screen bg-zinc-950 text-white">
        <div class="mx-auto max-w-6xl px-5 py-10">
            <header class="mb-8 flex items-center justify-between border-b border-zinc-800 pb-5">
                <strong class="text-xs tracking-[.25em] text-emerald-400">R6 / TOURNAMENT</strong>
                <a class="text-sm text-cyan-300 hover:underline" :href="'/draft?maps='+encodeURIComponent(choice ?? match?.live?.maps[match.live.index]?.map ?? '')+'&tournament='+encodeURIComponent(props.draftId)" target="_blank" rel="noopener noreferrer">Map pool ↗</a>
                <a class="text-sm text-zinc-300 hover:text-white" href="/draft">New draft ↗</a>
            </header>
            <p v-if="warning" class="text-amber-300">{{ warning }}</p>
            <p v-if="error" role="alert">{{ error }}</p>
            <p v-else-if="!data">Loading lineup…</p>
            <section v-else-if="!run" class="mx-auto max-w-2xl py-8">
                <h1 class="text-4xl font-black">Six Invitational</h1>
                <p class="my-5 text-zinc-400">Take one of 20 starting spots. Four teams per group qualify for playoffs. BO3 matches · BO5 grand final.</p>
                <select v-model="selected" aria-label="Tournament" class="w-full rounded-xl border border-zinc-700 bg-zinc-900 p-4">
                    <option v-for="(event,i) in data.events" :key="event.id" :value="i">{{ event.year }} · {{ event.name }} ({{ event.teams.length - 1 }} opponents)</option>
                </select>
                <label class="mt-4 block text-sm text-zinc-300">Replace a team
                    <select v-model="place" class="mt-2 w-full rounded-xl border border-zinc-700 bg-zinc-900 p-4">
                        <option v-for="(team,i) in field.flat()" :key="team" :value="i">Group {{ 'ABCD'[Math.floor(i/5)] }} · {{ team }}</option>
                    </select>
                </label>
                <div class="my-6 rounded-2xl bg-zinc-900 p-6">
                    <h2 class="mb-4 font-bold text-emerald-400">Your draft · {{ lineup(data).rating }} OVR</h2>
                    <p class="mb-3 text-xs text-zinc-400">Player strength · 80% position + 20% OVR</p>
                    <div v-for="p in data.players" :key="p.name" class="flex justify-between border-t border-zinc-800 py-3">
                        <span>{{ p.name }}<small class="block text-zinc-400">{{ origin(p) }}</small></span><span class="uppercase text-zinc-400">{{ p.role }} · {{ p.fit ?? p.rating }} / {{ p.rating }} OVR</span>
                    </div>
                    <p class="pt-3">Coach · {{ data.coach.name }}<small class="block text-zinc-400">{{ origin(data.coach) }}</small></p>
                </div>
                <button class="w-full rounded-xl bg-emerald-400 p-4 font-black text-black hover:bg-emerald-300" @click="run = start(data.events[selected], lineup(data), true, field.flat()[place])">Start tournament →</button>
            </section>
            <template v-else>
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h1 class="text-3xl font-black">{{ run.name }}</h1>
                    <a href="#playoffs" class="rounded-lg border border-emerald-500/40 px-4 py-2 text-sm font-bold text-emerald-300">Playoff bracket ↓</a>
                </div>
                <p v-if="!run.si" class="mb-4 text-amber-300">Legacy format · <button class="underline" @click="reset">Start a new SI tournament</button></p>
                <p v-else class="mb-4 text-sm text-zinc-400">Your draft replaces {{ run.replaced }} · {{ run.name }}</p>
                <button v-if="match" class="mb-4 text-sm font-bold text-emerald-300 hover:underline" @click="inspect(match.b)">Opponent roster · {{ opponent.name }} · {{ edition.name }} ↗</button>
                <dialog ref="dialog" class="fixed inset-0 m-auto w-full max-w-lg rounded-2xl bg-zinc-900 p-6 text-white backdrop:bg-black/75">
                    <form method="dialog"><button class="float-right rounded-lg bg-zinc-800 px-3 py-1">Close</button></form>
                    <h2 class="text-xl font-black">{{ inspected?.name ?? 'Your draft' }}</h2>
                    <p class="mb-4 text-sm text-emerald-300">{{ inspected ? edition.name : 'Custom roster' }}</p>
                    <div v-for="p in inspected?.roster ?? data.players" :key="p.name" class="border-t border-zinc-700 py-3 text-sm">
                        <div class="flex justify-between"><strong>{{ p.name }}</strong><span>{{ p.role }} · {{ p.fit ?? p.rating }} / {{ p.rating }} OVR</span></div>
                        <small class="text-zinc-400">{{ inspected ? inspected.name + ' · ' + edition.name : origin(p) }}</small>
                    </div>
                    <p class="mt-2 text-sm">Coach · {{ inspected ? inspected.coaches?.join(', ') || 'Unknown' : data.coach.name + ' · ' + origin(data.coach) }}</p>
                </dialog>
                <details class="mb-5 text-sm">
                    <summary class="cursor-pointer font-bold text-zinc-300">Your draft · Roster origins</summary>
                    <div v-for="person in [...data.players, data.coach]" :key="person.name" class="mt-2 flex flex-wrap justify-between gap-2">
                        <span>{{ person.role || 'Coach' }} · {{ person.name }}</span>
                        <span class="text-zinc-400">{{ origin(person) }}</span>
                    </div>
                </details>
                <section class="rounded-3xl border border-emerald-500/25 bg-emerald-500/5 p-6" aria-live="polite">
                    <p v-if="previous" class="mb-5 text-sm text-zinc-300">
                        {{ previous.stage }} · {{ previous.winner === 0 ? 'Win' : 'Loss' }} vs {{ run.teams[previous.b].name }} ·
                        <span v-for="score in previous.scores" :key="score.map" class="mr-3">{{ score.map }} {{ score.left }}–{{ score.right }}</span>
                    </p>
                    <LiveMatch v-if="match?.live" :game="match.live" :opponent="opponent.name" @finish="advance(run, match.live.scores)" />
                    <template v-else-if="match">
                        <p v-if="match.poolChanged" class="mb-3 text-sm text-amber-300">Pool updated. This veto restarted because a previously selected map was removed.</p>
                        <p class="text-xs font-bold uppercase tracking-widest text-emerald-400">{{ match.stage }} · {{ 'BO' + seriesSize(run) }}</p>
                        <h2 class="my-4 flex flex-wrap items-center gap-3 text-2xl font-black">
                            Your draft <span class="text-zinc-500">vs</span>
                            <img v-if="opponent.logo" :src="opponent.logo" alt="" class="size-10 object-contain" @error="$event.target.hidden = true">
                            {{ opponent.name }}
                        </h2>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <strong class="text-xl">{{ ready ? 'Map order locked' : step + ' a map' }}</strong>
                            <span class="text-sm text-zinc-400">{{ ready ? 'Ready to play' : 'Your turn · Opponent responds automatically' }}</span>
                        </div>
                        <p v-if="!ready" class="mt-2 text-sm text-zinc-400">Simulated strength · You / Opponent</p>
                        <div v-if="!ready" class="my-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <button v-for="map in maps" :key="map" :disabled="!!status(map)" :aria-pressed="choice === map"
                                class="rounded-xl border bg-zinc-900 p-4 text-left enabled:hover:border-white"
                                :class="choice === map ? 'border-white ring-1 ring-white' : 'border-zinc-700'"
                                @click="choice = map">
                                <strong :class="{'line-through text-zinc-500':status(map).includes('ban')}">{{ map }}</strong>
                                <div v-if="status(map)" class="mt-2 text-xs font-bold uppercase" :class="status(map).includes('ban') ? 'text-red-300' : 'text-emerald-300'">{{ status(map) }}</div>
                                <div v-else class="mt-2 text-sm tabular-nums"><span class="text-emerald-400">{{ run.teams[0].strengths[map] }}</span> / {{ opponent.strengths[map] }}</div>
                            </button>
                        </div>
                        <button v-if="!ready" :disabled="!choice" class="w-full rounded-xl py-3 font-black text-black disabled:opacity-40"
                            :class="step === 'Pick' ? 'bg-emerald-400' : 'bg-red-300'" @click="confirmChoice">{{ step }} {{ choice || 'map' }}</button>
                        <div v-else>
                            <div v-for="(map,i) in match.pool" :key="map" class="mt-3 flex items-center justify-between rounded-xl bg-zinc-900 p-4">
                                <strong>{{ i+1 }} · {{ map }}</strong>
                                <span class="text-sm text-emerald-300">{{ match.picks ? status(map) : 'Map ' + (i+1) }}</span>
                            </div>
                            <h3 class="mt-6 font-black">Operator lineup</h3>
                            <p class="mb-3 text-sm text-zinc-400">Pick five of twelve per side. Selecting a teammate's operator swaps them. Adaptive changes tactics after a lost round.</p>
                            <div class="grid gap-4 md:grid-cols-2">
                                <section v-for="(kit,type) in kits" :key="type" class="rounded-xl bg-zinc-950/70 p-4">
                                    <h4 class="mb-2 text-xs font-black uppercase tracking-widest" :class="type?'text-sky-300':'text-amber-300'">{{ type?'Defense':'Attack' }}</h4>
                                    <label class="mb-3 flex items-center justify-between text-sm">Game plan
                                        <select class="rounded-lg bg-zinc-800 px-3 py-2" :value="match.strategy?.[type] ?? 'Adaptive'" @change="setStrategy(type,$event.target.value)">
                                            <option v-for="name in strategies[type]" :key="name">{{ name }}</option>
                                        </select>
                                    </label>
                                    <p class="mb-3 text-xs text-zinc-400">{{ explanations[match.strategy?.[type] ?? 'Adaptive'] }}</p>
                                    <label v-for="(player,i) in data.players" :key="i" class="block border-t border-zinc-800 py-2">
                                        <span class="flex items-center justify-between gap-2 text-sm">{{ player.name }}
                                            <select :value="operator(type,i)" :aria-label="player.name+(type?' defense':' attack')" class="rounded-lg bg-zinc-800 px-3 py-1 font-bold" @change="selectOperator(type,i,$event.target.value)">
                                                <option v-for="op in kit" :key="op[0]">{{ op[0] }}</option>
                                            </select>
                                        </span>
                                        <small class="mt-1 block text-zinc-400">{{ kit.find(op=>op[0]===operator(type,i))?.[2] }}</small>
                                    </label>
                                </section>
                            </div>
                            <button class="mt-5 w-full rounded-xl bg-emerald-400 px-6 py-3 font-black text-black" @click="beginLive(run,data)">Start live match →</button>
                        </div>
                    </template>
                    <template v-else>
                        <h2 class="text-3xl font-black text-emerald-400">{{ run.champion === 0 ? 'You won the tournament!' : 'Champion · ' + run.teams[run.champion].name }}</h2>
                        <p class="mt-3">Your record · {{ results.filter(m => m.winner === 0).length }} wins / {{ results.filter(m => m.winner !== 0).length }} losses</p>
                    </template>
                </section>
                <SiBoard v-if="run.si" :run="run" :edition="edition" @inspect="inspect" />
                <template v-else>
                <PlayoffBracket :run="run" :year="Number(edition.year)" />
                <div class="mt-8 grid gap-6 md:grid-cols-2">
                    <section v-for="(group,i) in run.groups" :key="i">
                        <h2 class="mb-3 font-black">Group {{ 'ABCD'[i] }}</h2>
                        <table class="w-full text-right text-sm tabular-nums">
                            <thead class="text-zinc-400"><tr><th class="text-left">Team</th><th>W</th><th>L</th><th>Round ±</th></tr></thead>
                            <tbody>
                                <tr v-for="(id,rank) in standings(run,group)" :key="id" class="border-t border-zinc-800" :class="{'text-emerald-400':id===0,'bg-zinc-900':rank<2}">
                                    <td class="py-2 text-left">{{ rank+1 }} · {{ run.teams[id].name }}
                                        <small class="block text-zinc-400">{{ id === 0 ? 'Custom roster' : edition.name }}</small>
                                    </td>
                                    <td>{{ run.teams[id].wins }}</td><td>{{ run.teams[id].losses }}</td><td>{{ run.teams[id].diff }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>
                </div>
                <p class="my-4 text-xs text-zinc-400">Top two qualify · Tiebreaks by round difference, then initial draw order.</p>
                </template>
                <h2 class="my-5 text-xl font-black">Match results</h2>
                <div v-for="(m,i) in [...run.history].reverse()" :key="i" class="border-t border-zinc-800 py-3 text-sm sm:flex sm:justify-between">
                    <p><span class="mr-3 text-zinc-400">{{ m.stage }}{{ m.day ? " · Day " + m.day : "" }}</span>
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
