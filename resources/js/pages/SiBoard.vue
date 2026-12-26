<script setup>
import { computed, ref } from 'vue';
import { bracket, groupTable } from '../sixInvitational';
const props = defineProps({run:Object, edition:Object});
defineEmits(['inspect']);
const day = ref(0);
const current = computed(()=>props.run.queue[0]?.day ?? 5);
const tree = computed(()=>bracket(props.run));
const lanes = computed(()=>['U','L'].map(prefix=>tree.value.filter(r=>r.key.startsWith(prefix) || (prefix==='U' && r.key==='GF'))));
const signed = n => n>0 ? '+'+n : n;
const seed = ref(['bg-sky-950','bg-emerald-950','bg-emerald-950','bg-amber-950','bg-red-950']);
function placeholder(ref) {
    if (/^[A-D]/.test(ref)) return 'Group '+ref[0]+' · #'+ref[1];
    return ref.startsWith('-') ? 'Loser '+ref.slice(1) : 'Winner '+ref;
}
</script>
<template>
    <div class="my-6 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-black">Groups · {{ edition.name }}</h2>
        <select v-model="day" aria-label="Group standings by playday" class="rounded-lg bg-zinc-900 p-2 text-sm">
            <option :value="0">Latest · Playday {{ current }}</option>
            <option v-for="d in current" :key="d" :value="d">Playday {{ d }}</option>
        </select>
    </div>
    <div class="grid gap-4 lg:grid-cols-2">
        <div v-for="(group,i) in run.groups" :key="i" class="overflow-x-auto rounded-xl border border-zinc-800 bg-zinc-900">
            <h3 class="p-3 text-sm font-bold">Group {{ 'ABCD'[i] }}</h3>
            <table class="w-full min-w-[425px] text-right text-xs tabular-nums">
                <thead class="text-zinc-400"><tr><th>#</th><th class="text-left">Team</th><th>Match</th><th>Rounds</th><th>Pts</th><th>GD</th><th>RD</th></tr></thead>
                <tbody>
                    <tr v-for="(r,j) in groupTable(run,group,day || current)" :key="r.id" :class="seed[j]">
                        <td>{{ j+1 }}</td>
                        <td><button class="flex items-center gap-2 text-left hover:underline" :class="{'font-black text-emerald-300':r.id===0}" @click="$emit('inspect',r.id)">
                            <img v-if="run.teams[r.id].logo" :src="run.teams[r.id].logo" alt="" class="size-5 object-contain" @error="$event.target.hidden=true">
                            {{ run.teams[r.id].name }}
                        </button></td>
                        <td>{{ r.w }}–{{ r.l }}</td><td>{{ r.rw }}–{{ r.rl }}</td><td class="font-black">{{ r.pts }}</td><td>{{ signed(r.gd) }}</td><td>{{ signed(r.rd) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p class="my-4 text-xs leading-6 text-zinc-400">1 · Upper quarterfinals &nbsp; 2–3 · Upper round 1 &nbsp; 4 · Lower round 1 &nbsp; 5 · Eliminated<br>
        2–0 / 2–1 / 1–2 / 0–2 → 4 / 3 / 1 / 0 points. Ties use map difference, round difference, then initial order. Select a team to view its roster.</p>
    <section id="playoffs" class="scroll-mt-4">
        <h2 class="my-4 text-xl font-black">Playoffs · {{ edition.name }}</h2>
        <div class="overflow-x-auto pb-5" tabindex="0" aria-label="Double elimination bracket">
            <div v-for="(lane,i) in lanes" :key="i" class="mb-5 min-w-[1190px]">
                <h3 class="mb-2 text-xs font-black uppercase tracking-widest" :class="i?'text-amber-300':'text-sky-300'">{{ i?'Lower':'Upper' }} bracket</h3>
                <div class="flex gap-4">
                    <div v-for="(round,col) in lane" :key="round.key" class="flex min-w-0 flex-1 flex-col">
                        <h4 class="rounded bg-zinc-800 p-2 text-center text-xs">{{ round.stage }} {{ round.key==='GF'?'· BO5':'' }}</h4>
                        <div v-for="game in round.games" :key="game.code" class="node relative flex flex-1 items-center py-2" :class="{end:!lane[col+1], merge:lane[col+1]?.games.length===round.games.length/2, incoming:lane[col-1]?.games.length===round.games.length*2}">
                            <div class="w-full rounded-lg border bg-zinc-900 px-2 py-1" :class="game.m && game.m===run.queue[0]?'border-emerald-400':'border-zinc-800'">
                                <div class="flex justify-between text-[10px] text-zinc-400">
                                    <span>{{ game.code }}</span>
                                    <span v-if="game.m?.live">{{ game.m.live.maps[game.m.live.index].map }} {{ game.m.live.left }}–{{ game.m.live.right }}</span>
                                    <span v-else-if="game.m && game.m===run.queue[0]" class="text-emerald-300">Up next</span>
                                    <span v-else-if="game.m?.winner!=null">FT</span>
                                </div>
                                <button v-for="row in game.rows" :key="row.ref" :disabled="row.id==null" class="flex w-full items-center gap-1 border-t border-zinc-800 py-1 text-left text-xs enabled:hover:underline"
                                    :class="row.id!=null && game.m?.winner===row.id?'font-bold text-emerald-300':''" @click="$emit('inspect',row.id)">
                                    <img v-if="run.teams[row.id]?.logo" class="size-4 object-contain" :src="run.teams[row.id].logo" alt="" @error="$event.target.hidden=true">
                                    <span class="flex-1">{{ run.teams[row.id]?.name ?? placeholder(row.ref) }}</span>{{ row.score }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
<style scoped>
td,th { padding: .55rem .35rem; white-space: nowrap; }
.node:not(.end)::after {content:"";position:absolute;left:100%;width:1rem;border-top:1px solid #52525b;}
.node.merge::after { width:.5rem; height:50%; border-right:1px solid #52525b; }
.node.merge:nth-of-type(odd)::after { top:50%; }
.node.merge:nth-of-type(even)::after { bottom:50%; border-top:0; border-bottom:1px solid #52525b; }
.node.incoming::before { content:""; position:absolute; right:100%; width:.5rem; border-top:1px solid #52525b; }
</style>
