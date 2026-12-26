<script setup>
import BankPlan from './BankPlan.vue';
import { imageInfo } from '../floorPlans.js';
import { computed,ref } from 'vue';
import { maps } from '../tournament.js';
import { center,layout,level,path,stride } from '../mapGeometry.js';

const props=defineProps({initial:String, draftId:String});
const name=ref(maps.includes(props.initial)?props.initial:maps[0]);
const floor=ref(0);
const site=ref(0);
const start=ref(null);
const end=ref(null);
const opened=ref([]),holes=ref([]);
function reset(){
    opened.value=[];
    holes.value=[];
    start.value=end.value=null;
}
function toggle(list,id){
    if(list.includes(id))list.splice(list.indexOf(id),1);
    else list.push(id);
}
const plan=computed(()=>layout(name.value,opened.value,holes.value));
const pair=computed(()=>plan.value.pairs[site.value]);
const nodes=computed(()=>[pair.value[0],pair.value[2]]);
const rooms=computed(()=>plan.value.rooms.filter(r=>level(r.id)===floor.value));
const route=computed(()=>end.value==null?[]:path(plan.value,start.value,end.value));
const portals=computed(()=>[...plan.value.stairs.map(s=>({...s,kind:'Stair'})),...plan.value.hatches.map(h=>({...h,kind:'Hatch'}))]
    .flatMap(p=>[{id:p.low,to:p.high,kind:p.kind},{id:p.high,to:p.low,kind:p.kind}])
    .filter(p=>level(p.id)===floor.value));
const label=id=>plan.value.floors[level(id)]+' '+plan.value.rooms[id].name;
const first=map=>layout(map).floors.indexOf('1F');
function select(map) {
    reset();
    name.value=map;
    floor.value=first(map);
    site.value=plan.value.pairs.findIndex(p=>level(p[0])===floor.value);
    start.value=end.value=null;
}
function mark(id) {
    if(start.value==null || end.value!=null) {
        start.value=id;
        end.value=null;
    } else end.value=id;
}
select(name.value);
</script>
<template>
    <main class="min-h-screen bg-[#0a1019] px-4 py-8 text-slate-100">
        <div class="mx-auto max-w-7xl">
            <header class="mb-6 flex items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[.25em] text-cyan-300">R6 / Competitive</p>
                    <h1 class="mt-1 text-3xl font-black">Map pool</h1>
                </div>
                <a class="rounded-lg border border-slate-600 px-4 py-2 text-sm" :href="draftId?'/draft?tournament='+encodeURIComponent(draftId):'/draft'">{{ draftId?'Tournament':'Draft' }} ↗</a>
            </header>
            <nav class="mb-6 flex gap-2 overflow-x-auto pb-2" aria-label="Map pool">
                <button v-for="map in maps" :key="map" :aria-pressed="map===name" @click="select(map)"
                    class="min-w-32 flex-1 rounded-xl border p-2 text-left text-xs font-bold"
                    :class="map===name?'border-cyan-400 bg-cyan-950':'border-slate-700 bg-slate-900 hover:border-slate-400'">
                    <svg :viewBox="layout(map).blueprint?imageInfo(layout(map),first(map)).view:'0 '+first(map)*stride+' 820 396'" class="mb-2 w-full overflow-hidden bg-slate-800" aria-hidden="true">
                        <BankPlan v-if="layout(map).blueprint" compact :floor="first(map)" :plan="layout(map)"/><template v-else><rect v-for="p in layout(map).pairs" :key="p[0]" :x="center(p[0]).x-78" :y="center(p[0]).y-62" width="156" height="124" fill="#28736c"/>
                        <line v-for="(w,i) in layout(map).walls" :key="i" v-bind="w" stroke="#9eb4c9" stroke-width="9"/>
                    </template></svg>
                    {{ map }}
                </button>
            </nav>
            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
                <section class="rounded-2xl border border-slate-700 bg-[#101c2a] p-4">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-2xl font-black">{{ name }}</h2>
                        <div class="flex gap-2">
                            <button v-for="(f,i) in plan.floors" :key="f" :aria-pressed="floor===i" class="rounded px-4 py-2 font-bold" :class="floor===i?'bg-cyan-300 text-slate-950':'bg-slate-800'" @click="floor=i">{{ f }}</button>
                        </div>
                    </div>
                    <div class="mb-3 flex flex-wrap items-center gap-3 text-xs font-semibold">
                        <span class="text-cyan-300">↕ Stairs · EXT Outside</span>
                        <span class="text-amber-300">▧ Hatch · ┄ Soft wall</span>
                        <span class="text-emerald-300">{{ opened.length }} walls · {{ holes.length }} hatches open</span>
                        <button class="ml-auto rounded bg-slate-700 px-3 py-1.5" @click="reset">Reset preview</button>
                    </div>
                    <div class="overflow-x-auto">
                        <svg :viewBox="plan.blueprint?imageInfo(plan,floor).view:'-6 '+(floor*stride-6)+' 832 408'" class="w-full min-w-[610px] overflow-hidden" aria-label="Interactive schematic">
                            <BankPlan v-if="plan.blueprint" :plan="plan" :floor="floor" :sites="nodes" :route="route" :start="start" @select="mark" @floor="floor=$event" @panel="toggle(opened,$event)" @hatch="toggle(holes,$event)"/>
                            <template v-else><g v-for="r in rooms" :key="r.id" role="button" tabindex="0" :aria-label="label(r.id)" @click="mark(r.id)" @keydown.enter="mark(r.id)"
                                :transform="'translate('+r.x+' '+r.y+')'" class="cursor-pointer hover:brightness-150">
                                <rect x="-82" y="-66" width="164" height="132" :fill="nodes.includes(r.id)?'#65461d':route.includes(r.id)||start===r.id?'#14665e':'#22344a'"/>
                                <text y="-36" text-anchor="middle" fill="#edf6ff" font-size="16" font-weight="600">{{ r.name }}</text>
                                <text v-if="nodes.includes(r.id)" y="10" text-anchor="middle" font-weight="900" font-size="32" fill="#ffd371">{{ nodes[0]===r.id?'A':'B' }}</text>
                                <text v-if="r.id===start || r.id===end" x="-70" y="12" font-size="12" fill="white">{{ r.id===start?'FROM':'TO' }}</text>
                            </g>
                            <g stroke="#98b3ce" stroke-width="5" fill="none" pointer-events="none">
                                <rect :y="floor*stride" width="820" height="396"/>
                                <line v-for="(wall,i) in plan.walls" :key="i" v-bind="wall"/>
                            </g>
                            <g v-for="door in portals" :key="door.id+'-'+door.to" @click="floor=level(door.to)" class="cursor-pointer"
                                :transform="'translate('+(center(door.id).x+(door.id<door.to?-75:1))+' '+(center(door.id).y+28)+')'">
                                <rect width="74" height="26" rx="4" fill="#071729" :stroke="door.kind==='Stair'?'#67e8f9':'#94a3b8'"/>
                                <text x="37" y="18" font-size="12" fill="white" text-anchor="middle">{{ door.kind }} {{ door.to>door.id?'↑':'↓' }}{{ plan.floors[level(door.to)] }}</text>
                            </g>
                        </template></svg>
                    </div>
                    <p class="mt-4 text-sm text-slate-300">Select two zones to trace a route. Click a wall or hatch to preview an opening. Hatches only allow drops. Exterior breaches provide entry from outside. This preview does not affect live matches.</p>
                    <div v-if="start!=null" class="mt-3 flex flex-wrap items-center gap-2 text-sm text-emerald-300">
                        <button v-for="id in route.length?route:[start]" :key="id" class="rounded bg-emerald-950 px-2 py-1" @click="floor=level(id)">{{ label(id) }}</button>
                        <button class="underline" @click="start=end=null">Clear</button>
                    </div>
                </section>
                <aside>
                    <h2 class="mb-3 text-xs font-bold uppercase tracking-widest text-slate-300">Bomb sites</h2>
                    <button v-for="(p,i) in plan.pairs" :key="i" @click="site=i;floor=level(p[0])" class="mb-2 block w-full rounded-xl border p-3 text-left text-sm"
                        :class="site===i?'border-amber-400 bg-amber-950/40':'border-slate-700 bg-slate-900'">
                        <span class="block"><b class="mr-3 text-amber-300">A</b>{{ label(p[0]) }}</span>
                        <span class="block"><b class="mr-3 text-amber-300">B</b>{{ label(p[2]) }}</span>
                    </button>
                    <p v-if="plan.blueprint" class="mt-5 text-xs text-slate-400">Uploaded plans · Estimated site positions and routes. S = stairs, H = hatch, Z = navigation zone. Only marked walls are interactive.</p><p v-else class="mt-5 text-xs leading-5 text-slate-400">Schematic layouts used in the simulation. Room shapes and connections are approximate.</p>
                    <a class="mt-3 block text-sm text-cyan-300" :href="plan.url" target="_blank" rel="noopener noreferrer">Ubisoft blueprints ↗</a>
                    <a class="mt-2 block text-sm text-cyan-300" href="https://stratbook.gg/maps" target="_blank" rel="noopener noreferrer">Stratbook maps ↗</a>
                </aside>
            </div>
        </div>
    </main>
</template>
