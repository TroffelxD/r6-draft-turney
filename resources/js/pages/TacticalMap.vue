<script setup>
import BankPlan from './BankPlan.vue';
import { imageInfo } from '../floorPlans.js';
import { computed, ref } from 'vue';
import { kits } from '../operators';
import { path, floorAt, level, stride } from '../mapGeometry';
import { strategies, explanations } from '../tactics';

function choosePlan(type,value) {
    props.game.strategy ??= ['Adaptive','Adaptive'];
    props.game.strategy[type]=value;
}
import { layout, roomAt, width, height, center } from '../tacticalMap.js';

const props = defineProps({game:Object, speed:Number, paused:Boolean});
const board = computed(()=>props.game.board);
const plan = computed(()=>layout(props.game.maps[props.game.index].map,board.value.opened,board.value.holes));
const pinned=ref(null);
const floors=computed(()=>plan.value.floors);
const objective=computed(()=>level(props.game.planted ? roomAt(board.value.device) : props.game.action?.site ?? board.value.target));
const siteLabel=i=>board.value.sites.map((id,j)=>level(id)===i?'AB'[j]:'').filter(Boolean).join('/');
const floor=computed(()=>pinned.value ?? (tracked.value ? floorAt(tracked.value.pos) : objective.value));
const viewport=i=>plan.value.blueprint?imageInfo(plan.value,i).view:'-8 '+(i*stride-8)+' 836 412';
const occupants=(s,i)=>props.game.sides[s].filter(p=>p.alive && floorAt(p.pos)===i);
const stairs=computed(()=>plan.value.stairs.flatMap(({low,high})=>[
    {id:low,to:high},{id:high,to:low}
]).filter(s=>level(s.id)===floor.value));
const ports=computed(()=>plan.value.hatches.flatMap(({low,high,open})=>[
    {id:low,to:high,open},{id:high,to:low,open}
]).filter(h=>level(h.id)===floor.value));
function view(i) {
    selected.value=null;
    pinned.value=i;
}
const description = p=>kits.flat().find(k=>k[0]===p.op)?.[2];
const devices = computed(()=>[
    ...(board.value.jammer.absent?[]:[{...board.value.jammer,label:'J',inactive:board.value.jammer.off>0,title:'Jammer'}]),
    ...(board.value.camera.absent?[]:[{...board.value.camera,label:'C',inactive:!board.value.camera.charges || board.value.camera.off,title:'Camera'}]),
    ...(board.value.trap?[{...board.value.trap,label:'T',title:'Trap'}]:[]),
]);
const panels = computed(()=>plan.value.panels.filter(p=>plan.value.key ? level(p.id)===floor.value : p.vertical));
const charge = panel=>props.game.sides[props.game.attack].find(p=>p.alive && p.breach?.code===panel.code)?.charging;
const panelColor = p=>p.open?'#72fbd3':p.code===board.value.reinforced?'#ef8dff':'#ffb83d';
const colors = ['#52efb5','#ffad69'];
const selected = ref(null);
const tracked = computed(()=>selected.value==null ? null : props.game.sides.flat()[selected.value]);
const showRoutes=ref(true);
const clockLabel=t=>Math.floor(t/60)+':'+String(t%60).padStart(2,'0');
const zone=id=>plan.value.rooms[id].name;
const orders=side=>[...new Set(props.game.sides[side].filter(p=>p.alive).map(p=>zone(p.pos.dest)))].join(' / ');
const defenseOrders=computed(()=>orders(1-props.game.attack));
const attackOrders=computed(()=>orders(props.game.attack));
const lane=computed(()=>Number(board.value.target===board.value.sites[1]));
function routeFor(p){
    if (!p?.alive || p.aid || p.charging || p.stun || props.game.result || floorAt(p.pos)!==floor.value) return '';
    const pos=p.pos;
    const start=pos.route.at(-1)?.node ?? pos.node;
    const ids=path(plan.value,start,pos.dest);
    const rest=ids.slice(1).flatMap((id,i)=>[...(plan.value.via?.[ids[i]+'-'+id]??[]),center(id,plan.value)]);
    const points=[pos,...pos.route,...rest];
    const exit=points.findIndex(pt=>floorAt(pt)!==floor.value);
    const segment=points.slice(0,exit<0?points.length:exit);
    return segment.length>1?segment.map(pt=>pt.x+','+pt.y).join(' '):'';
}
const route=computed(()=>routeFor(tracked.value));
const teamRoutes=computed(()=>!showRoutes.value || tracked.value || !board.value.play ? [] :
    props.game.sides.flatMap((side,s)=>side.map(p=>({points:routeFor(p),color:colors[s],key:s+'-'+p.slot}))).filter(r=>r.points));
const job = p=>p.down?'DBNO':!p.alive?'Out':p.stun?'Stunned':p.task ?? 'Deploy';
const shot = computed(()=>props.game.board.shot);
const duration = computed(()=>props.paused || props.game.result ? '0ms' : Math.max(90,900/props.speed)+'ms');
const room = p=>plan.value.rooms[roomAt(p.pos)].name;
function follow(i) {
    pinned.value=null;
    selected.value = selected.value===i ? null : i;
}
</script>
<template>
    <section class="mb-5 overflow-hidden rounded-2xl border border-slate-700 bg-[#0b111a]">
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-700 px-4 py-3 text-xs">
            <strong class="tracking-widest text-slate-200">2D · {{ game.maps[game.index].map.toUpperCase() }}</strong>
            <span class="text-slate-400">{{ plan.blueprint?game.maps[game.index].map+' · Estimated routes':'Tactical schematic' }} · {{ paused ? 'Paused' : speed+'×' }}</span>
            <a class="text-cyan-300 underline" :href="plan.url" target="_blank" rel="noopener noreferrer">Ubisoft blueprints ↗</a>
            <span class="font-mono text-yellow-300">{{ game.planted ? '◆ DEFUSER LIVE' : 'A / B · SITES' }}</span>
        </header>
        <div v-if="board.calls" class="flex flex-wrap justify-between gap-2 border-b border-slate-800 bg-slate-950/60 px-4 py-2 text-xs">
            <strong :style="{color:colors[game.attack]}">ATK · {{ board.calls[0] }} · {{ game.planted?'Hold':board.execute?'Execute':'Approach' }}</strong>
            <span class="text-amber-200">{{ game.planted?'Device':'Target' }} · {{ plan.rooms[game.planted ? roomAt(board.device) : game.action?.site ?? board.target].name }}</span>
            <strong :style="{color:colors[1-game.attack]}">DEF · {{ game.planted?'Retake':board.calls[1] }}</strong>
        </div>
        <div v-if="board.play && board.pushAt && !game.result" class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 px-4 py-2 text-xs">
            <span v-if="game.planted" :style="{color:colors[game.attack]}">
                Guard {{ zone(roomAt(board.device)) }} · {{ attackOrders }}
            </span>
            <span v-else :style="{color:colors[game.attack]}">
                {{ board.pivot?'Rotated':'Main' }} · {{ zone(board.play.entries[lane]) }}
                → {{ zone(board.target) }} · Flank {{ zone(board.play.entries[1-lane]) }}
                <b v-if="!board.execute"> · Push {{ clockLabel(board.pushAt) }}</b>
            </span>
            <button type="button" class="rounded border border-slate-600 px-2 py-1 hover:bg-slate-800" :aria-pressed="showRoutes" @click="tracked ? follow(selected) : showRoutes=!showRoutes">
                {{ tracked?'Stop following '+tracked.name:showRoutes?'Hide routes':'Show routes' }}
            </button>
            <span :style="{color:colors[1-game.attack]}">
                {{ game.planted?'Retake':game.time>board.recallAt?board.calls[1]:'Hold sites' }} · {{ defenseOrders }}
                <b v-if="!game.planted && game.time>board.recallAt"> · Recall {{ clockLabel(board.recallAt) }}</b>
            </span>
        </div>
        <details v-if="!game.finished" class="border-b border-slate-800 px-4 py-2 text-xs">
            <summary class="cursor-pointer font-bold text-emerald-300">Game plan · next round</summary>
            <div class="my-3 grid gap-4 sm:grid-cols-2">
                <label v-for="(options,type) in strategies" :key="type">
                    <span class="flex items-center justify-between gap-2">
                        {{ type ? 'Defense' : 'Attack' }}
                        <select :value="game.strategy?.[type] ?? 'Adaptive'" @change="choosePlan(type,$event.target.value)" class="rounded bg-slate-800 p-2 text-white">
                            <option v-for="option in options" :key="option">{{ option }}</option>
                        </select>
                    </span>
                    <span class="mt-2 block text-slate-400">{{ explanations[game.strategy?.[type] ?? 'Adaptive'] }}</span>
                </label>
            </div>
        </details>
        <div class="flex flex-wrap gap-4 px-4 pt-3 text-xs">
            <span v-for="(id,i) in board.sites" :key="id"><b class="text-amber-300">{{ 'AB'[i] }}</b> · {{ floors[level(id)] }} {{ plan.rooms[id].name }}</span>
        </div>
        <div class="grid gap-2 px-3 pt-3" :class="floors.length===2?'grid-cols-2':floors.length===4?'grid-cols-2 lg:grid-cols-4':'grid-cols-3'">
            <button v-for="(label,i) in floors" :key="label" :aria-pressed="floor===i" @click="view(i)"
                class="flex items-center justify-between gap-2 rounded-lg border p-2 text-left"
                :class="floor===i?'border-cyan-300 bg-cyan-950/60':'border-slate-700 bg-slate-900'">
                <span>
                    <strong class="text-sm">{{ label }}</strong>
                    <span class="ml-1 text-[10px] text-amber-300">{{ siteLabel(i) }}</span>
                    <span class="block text-xs tabular-nums"><span class="text-emerald-300">{{ occupants(0,i).length }}</span> / <span class="text-orange-300">{{ occupants(1,i).length }}</span></span>
                </span>
                <svg :viewBox="viewport(i)" class="hidden w-28 sm:block" aria-hidden="true">
                    <BankPlan v-if="plan.blueprint" compact :floor="i" :plan="plan"/><template v-else><rect :y="i*stride" width="820" height="396" fill="#060c17"/>
                    <line v-for="(w,k) in plan.walls" :key="k" v-bind="w" stroke="#45566e" stroke-width="8"/>
                    </template><g v-for="s in [0,1]" :key="s">
                        <circle v-for="p in occupants(s,i)" :key="p.slot" :cx="p.pos.x" :cy="p.pos.y" r="20" :fill="colors[s]"/>
                    </g>
                </svg>
            </button>
        </div>
        <div class="flex justify-between gap-2 px-4 pt-2 text-xs text-slate-300">
            <span>{{ tracked?'Following '+tracked.name:pinned==null?'Following sites':'Floor locked' }} · {{ floors[floor] }}</span>
            <button class="text-cyan-300 hover:underline" @click="view(null)">Follow sites · {{ floors[objective] }}</button>
        </div>
        <div class="grid lg:grid-cols-[minmax(0,1fr)_185px]">
            <div class="self-center p-2 sm:p-4">
                <svg :viewBox="viewport(floor)" role="img" aria-label="Top-down live match with player positions, stairs and hatches" class="block w-full overflow-hidden">
                    <defs>
                        <pattern id="tactical-grid" width="16" height="16" patternUnits="userSpaceOnUse">
                            <path d="M16 0 H0 V16" stroke="#71839e" stroke-opacity=".14" fill="none"/>
                        </pattern>
                        <pattern id="zone" width="10" height="10" patternUnits="userSpaceOnUse" patternTransform="rotate(35)">
                            <path d="M0 0 V10" stroke="#fbbf24" stroke-opacity=".13" stroke-width="4"/>
                        </pattern>
                    </defs><BankPlan v-if="plan.blueprint" live :plan="plan" :floor="floor" :sites="board.sites" @floor="view"/><template v-else>
                    <g v-for="r in plan.rooms.slice(floor*15,floor*15+15)" :key="r.id" :transform="'translate('+r.x+' '+r.y+')'">
                        <rect :x="-width/2" :y="-height/2" :width="width" :height="height" :fill="game.board.sites.includes(r.id)?'#352f20':r.id%2?'#172434':'#14202e'"/>
                        <rect x="-82" y="-66" width="164" height="132" fill="url(#tactical-grid)"/>
                        <template v-if="game.board.sites.includes(r.id)">
                            <rect x="-74" y="-58" width="148" height="116" rx="5" fill="url(#zone)" stroke="#e9b64d" stroke-dasharray="6 5"/>
                            <text x="0" y="12" font-size="38" text-anchor="middle" fill="#ffce56" font-weight="900">{{ game.board.sites[0]===r.id?'A':'B' }}</text>
                        </template>
                        <text text-anchor="middle" y="-43" font-size="12" font-weight="700" letter-spacing="1" :fill="game.board.sites.includes(r.id)?'#ffe596':'#a6b7cd'">{{ r.name.toUpperCase() }}</text>
                    </g>
                    <g stroke="#889cb3" stroke-width="5" stroke-linecap="square" fill="none">
                        <rect :y="floor*stride" width="820" height="396"/>
                        <line v-for="(w,i) in plan.walls" :key="i" v-bind="w"/>
                    </g>
                    </template><g v-for="panel in panels" :key="panel.code" :transform="'translate('+panel.x+' '+panel.y+') rotate('+(panel.vertical?0:90)+')'+(plan.blueprint?' scale(.42)':'')">
                        <title>{{ panel.open?'Open breach':panel.code===board.reinforced?'Reinforced wall':'Soft wall' }}</title>
                        <path d="M-9 -25 H9 M-9 25 H9" :stroke="panelColor(panel)" stroke-width="4"/>
                        <path v-if="!panel.open" d="M0 -23 V23" :stroke="panelColor(panel)" stroke-width="9" stroke-dasharray="6 2"/>
                        <path v-else d="M-11 -5 L-16 0 -11 5 M11 -5 L16 0 11 5" stroke="#72fbd3" stroke-width="2" fill="none"/>
                        <g v-if="charge(panel)">
                            <rect x="-18" y="-10" width="36" height="20" rx="4" fill="#991b1b"/>
                            <text text-anchor="middle" y="5" font-size="13" fill="#fff">{{ charge(panel) }}s</text>
                        </g>
                        <circle v-if="board.flash?.code===panel.code" :r="52-board.flash.left*5" fill="#ffb83d24" stroke="#ffe0a6" stroke-dasharray="5 6" :opacity="board.flash.left/6"/>
                    </g>
                    <template v-if="!plan.blueprint"><g v-for="s in stairs" :key="'stairs'+s.to" class="cursor-pointer" @click="view(level(s.to))"
                        :transform="'translate('+(center(s.id).x-75)+' '+(center(s.id).y+28)+')'">
                        <rect width="66" height="26" rx="4" fill="#103344" stroke="#67e8f9"/>
                        <path d="M5 19h5v-6h5V7h5" stroke="#67e8f9" stroke-width="2" fill="none"/>
                        <text x="24" y="18" fill="#cffafe" font-size="13">{{ s.id<s.to?'↑':'↓' }} {{ floors[level(s.to)] }}</text>
                    </g>
                    <g v-for="h in ports" :key="'port'+h.to" class="cursor-pointer" @click="view(level(h.to))"
                        :transform="'translate('+(center(h.id).x+(h.id<h.to?-72:13))+' '+(center(h.id).y+26)+')'">
                        <rect width="60" height="27" rx="4" :fill="h.open?'#78350f':'#152030'" :stroke="h.open?'#fb923c':'#94a3b8'" :stroke-dasharray="h.open?'none':'4 3'"/>
                        <text x="30" y="18" text-anchor="middle" :fill="h.open?'#ffedd5':'#cbd5e1'" font-size="12">{{ h.open?'OPEN':'Hatch' }} {{ h.id<h.to?'↑':'↓' }}</text>
                    </g>
                    <circle v-if="!board.jammer.off" :cx="board.jammer.x" :cy="board.jammer.y" r="112" fill="#c084fc0c" stroke="#d8b4fe" stroke-opacity=".5" stroke-dasharray="4 8"/>
                    </template><g v-for="dev in devices" :key="dev.label" :transform="'translate('+dev.x+' '+dev.y+')'" :opacity="dev.inactive ? 0.28 : 1">
                        <title>{{ dev.title }}</title>
                        <rect x="-10" y="-10" width="20" height="20" rx="4" fill="#2b1641" stroke="#d8b4fe"/>
                        <text text-anchor="middle" y="5" font-size="13" fill="#f3e8ff" font-weight="bold">{{ dev.label }}</text>
                    </g>
                    <g v-if="board.smoke" :transform="'translate('+center(board.smoke.site,plan).x+' '+center(board.smoke.site,plan).y+')'">
                        <rect x="-78" y="-62" width="156" height="124" rx="20" fill="#cbd5e16b"/>
                        <text y="-15" text-anchor="middle" fill="white" font-size="13">Smoke · {{ board.smoke.left }}s</text>
                    </g>
                    <g v-for="(d,i) in board.drones" :key="'drone'+i">
                        <g v-if="d.alive && d.launched" :style="{transform:'translate('+d.x+'px,'+d.y+'px)',transition:'transform '+duration+' linear'}" :color="d.jammed?'#f87171':'#67e8f9'">
                            <title>{{ d.jammed?'Signal lost':'Recon drone' }}</title>
                            <circle r="16" stroke="currentColor" fill="#082f49" stroke-dasharray="3 4"/>
                            <rect x="-9" y="-6" width="18" height="12" rx="3" fill="currentColor"/>
                            <path d="M-10 -8 V8 M10 -8 V8" stroke="currentColor" stroke-width="4"/>
                            <circle r="3" fill="#082f49"/>
                        </g>
                    </g>
                    <circle v-if="board.field" :cx="board.field.x" :cy="board.field.y" r="85" fill="#c084fc33" stroke="#d8b4fe" stroke-dasharray="6 4"/>
                    <polyline v-for="line in teamRoutes" :key="line.key" :points="line.points" fill="none" :stroke="line.color" stroke-dasharray="4 4" stroke-width="1.7" opacity=".8" pointer-events="none"/>
                    <polyline v-if="route" :points="route" fill="none" stroke="#fff" stroke-dasharray="5 6" stroke-width="2.5"/>
                    <g v-if="game.board.device" :transform="'translate('+game.board.device.x+' '+game.board.device.y+')'">
                        <circle r="24" fill="#fc455036" stroke="#ff616b" stroke-width="2"/>
                        <path d="M0 -14 L14 0 0 14 -14 0Z" fill="#ff4758" stroke="white" stroke-width="2"/>
                    </g>
                    <g v-for="d in board.devices.filter(d=>!d.spent)" :key="d.kind"
                        :transform="'translate('+(d.x+48)+' '+(d.y+45)+')'" :opacity="d.off ? 0.5 : 1">
                        <path d="M-48 -45 L-22 -8" stroke="#9984c7" stroke-dasharray="2 3"/>
                        <rect x="-26" y="-10" width="52" height="20" rx="4" fill="#211935" stroke="#b09bdf"/>
                        <text text-anchor="middle" y="4" fill="#eadbff" font-size="12">{{ d.off ? d.off+'s' : d.kind }}</text>
                    </g>
                    <g v-for="(q,k) in board.projectiles" :key="k">
                        <line :x1="q.from.x" :y1="q.from.y" :x2="q.to.x" :y2="q.to.y" stroke="#fef08a" stroke-dasharray="4 3" stroke-width="2"/>
                        <circle :cx="q.x" :cy="q.y" r="6" fill="#fef08a" stroke="#111827"/>
                        <text :x="q.x" :y="q.y-11" text-anchor="middle" font-size="13" fill="#fff">{{ q.kind }}</text>
                    </g>
                    <g v-for="(e,i) in board.effects" :key="'fx'+i" :transform="'translate('+e.x+' '+e.y+')'">
                        <circle :r="e.radius" :stroke="e.color" :fill="e.color" fill-opacity=".12" :opacity="e.left/4" stroke-width="2"/>
                        <text y="-15" text-anchor="middle" :fill="e.color" font-size="15" font-weight="bold">{{ e.kind }}</text>
                    </g>
                    <g v-for="(team,s) in game.sides" :key="'aid'+s">
                        <line v-for="p in team.filter(p=>p.aid)" :key="p.slot" :x1="p.pos.x" :y1="p.pos.y"
                            :x2="team[p.aid.slot].pos.x" :y2="team[p.aid.slot].pos.y" stroke="#86efac" stroke-width="3" stroke-dasharray="4 3"/>
                    </g>
                    <g v-for="(p,i) in game.sides.flat()" v-show="floorAt(p.pos)===floor" :key="game.index+'-'+game.round+'-'+i+'-'+floorAt(p.pos)"
                        :style="{transform:'translate('+p.pos.x+'px,'+p.pos.y+'px)'+(plan.blueprint?' scale(.65)':''), transition:'transform '+duration+' linear', color:colors[Number(i>=5)]}"
                        class="cursor-pointer" @click="follow(i)">
                        <title>{{ p.name }} · {{ p.op }} · {{ room(p) }} · {{ job(p) }}</title>
                        <circle v-if="p.alive && (p.boost || p.cloak)" r="15" fill="none" :stroke="p.boost?'#67e8f9':'#c084fc'" stroke-width="2" stroke-dasharray="3 4"/>
                        <circle v-if="selected===i" r="17" stroke="white" fill="none" stroke-width="2"/>
                        <template v-if="p.alive">
                            <rect x="-12" y="11" width="24" height="4" rx="2" fill="#020617"/>
                            <rect x="-12" y="11" :width="24*p.hp/p.maxHp" height="4" rx="2" :fill="p.hp<40?'#fb7185':'currentColor'"/>
                            <text v-if="p.cut || p.pos.route[0]?.transfer" y="-19" text-anchor="middle" font-size="12" fill="#fde68a">{{ p.cut?'Hatch '+(5-p.cut)+'s':'↕ '+p.pos.route[0].transfer+'s' }}</text>
                            <circle v-if="p.hurt || p.blind" r="13" fill="none" stroke-width="3" :stroke="p.blind?'white':'#f43f5e'"/>
                            <text v-if="p.aid" y="-18" fill="#86efac" font-size="14" font-weight="bold" text-anchor="middle">+ {{ p.aid.left }}s</text>
                            <path v-if="p.mark" d="M-6 -21 H6 L0 -13Z" fill="#ff5c77"/>
                            <text v-if="p.stun || p.charging" y="-26" font-size="12" text-anchor="middle" fill="#fde68a">{{ p.stun ? 'TRAP' : 'BREACH' }} {{ p.stun || p.charging }}</text>
                            <path d="M10 -4 L18 0 10 4Z" :transform="'rotate('+p.pos.angle+')'" fill="currentColor"/>
                            <circle r="9" fill="currentColor" stroke="#0a111c" stroke-width="1.5"/>
                            <text y="4" text-anchor="middle" font-size="11" font-weight="900" fill="#09121d">{{ i%5+1 }}</text>
                            <circle v-if="game.action?.side===Math.floor(i/5) && game.action.index===i%5" r="14" fill="none" stroke="#facc15" stroke-width="3" pathLength="7" :stroke-dasharray="(7-game.action.remaining)+' 7'"/>
                        </template>
                        <g v-else-if="p.down">
                            <circle r="12" fill="#713f12" stroke="#facc15"/>
                            <path d="M-6 0H6 M0 -6V6" stroke="#fef08a" stroke-width="4"/>
                            <text y="-16" fill="#fde68a" font-size="13" text-anchor="middle">{{ p.down }}s</text>
                        </g>
                        <path v-else d="M-6 -6 L6 6 M6 -6 L-6 6" stroke="currentColor" opacity=".65" stroke-width="3"/>
                    </g>
                    <g v-if="shot" :opacity="1-shot.age/7" stroke-width="2.5" pointer-events="none">
                        <line v-if="Math.floor(shot.y1/stride)===Math.floor(shot.y2/stride)" :x1="shot.x1" :y1="shot.y1" :x2="shot.x2" :y2="shot.y2" :stroke="colors[shot.side]"/>
                        <text v-else-if="[Math.floor(shot.y1/stride),Math.floor(shot.y2/stride)].includes(floor)" :x="Math.floor(shot.y1/stride)===floor?shot.x1:shot.x2" :y="(Math.floor(shot.y1/stride)===floor?shot.y1:shot.y2)-20" text-anchor="middle" fill="#ffbf69" font-size="14">↕ Hatch hit</text>
                        <circle :cx="shot.x2" :cy="shot.y2" :r="12+shot.age*2" stroke="#fff" fill="none"/>
                    </g>
                </svg>
            </div>
            <div class="grid grid-cols-2 gap-3 p-3 lg:grid-cols-1 lg:border-l lg:border-slate-700">
                <div v-for="(side,s) in game.sides" :key="s" :style="{color:colors[s]}">
                    <p class="mb-1 text-[10px] font-black uppercase tracking-widest">{{ s ? 'Opponent' : 'Your draft' }} · {{ game.attack===s?'ATK':'DEF' }}</p>
                    <button v-for="(p,i) in side" :key="i" :aria-pressed="selected===s*5+i" class="flex w-full items-center gap-2 rounded px-1 py-1 text-xs hover:bg-white/10" :class="{'bg-white/15':selected===s*5+i,'opacity-50':!p.alive}" @click="follow(s*5+i)">
                        <b>{{ p.alive ? i+1 : '×' }}</b><span class="min-w-0 text-left"><span class="block truncate text-white">{{ p.name }}</span><small class="block text-slate-400">{{ floors[floorAt(p.pos)] }} · {{ job(p) }}</small></span><span class="ml-auto text-[10px]">{{ p.op }}</span>
                    </button>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap gap-x-4 gap-y-1 px-4 py-2 text-xs">
            <span class="text-cyan-300">Drones · {{ board.drones.filter(d=>d.alive && d.launched).length }} active</span>
            <span class="text-amber-300">Soft wall</span><span class="text-fuchsia-300">Reinforced</span>
            <span class="text-emerald-300">Breaches · {{ board.opened.length }}</span>
            <span class="text-rose-300">▼ Spotted</span>
            <span class="text-yellow-200">✚ DBNO · seconds to bleed out</span>
            <span class="text-green-300">+ Medical aid</span>
            <span v-if="!board.jammer.absent" class="text-purple-200">J Jammer {{ board.jammer.off ? '(' + board.jammer.off + 's offline)' : '' }}</span>
            <span v-if="!board.camera.absent">C Camera</span><span v-if="board.trap">T Trap</span>
            <span v-if="board.drones.some(d=>d.hacked && d.alive)" class="text-orange-300">Drone captured</span>
        </div>
        <footer class="border-t border-slate-700 px-4 py-2 text-xs text-slate-300">
            <span v-if="tracked">{{ tracked.name }} · {{ tracked.op }} · {{ tracked.role }} · {{ room(tracked) }} · {{ tracked.down?'DBNO':tracked.alive?tracked.hp+' HP':'Eliminated' }} · Armor {{ tracked.armor }} · {{ tracked.utility || 'No throwable' }} {{ tracked.medkit?'· Medkit':'' }} · {{ description(tracked) }}</span>
            <span v-else>Select a player to see their route · × Eliminated · Solid line = hit · Dashed yellow = projectile</span>
        </footer>
    </section>
</template>
