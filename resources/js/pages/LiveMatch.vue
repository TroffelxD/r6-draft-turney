<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import TacticalMap from './TacticalMap.vue';
import { equip } from '../operators';
import { prepare } from '../combat';
import { deploy,layout } from '../tacticalMap';
import { tick, nextRound } from '../liveMatch';

const props = defineProps({ game: Object, opponent: String });
defineEmits(['finish']);
const game=props.game;
if(game.board && layout(game.maps[game.index].map).blueprint && game.sides.flat().some(p=>!p.pos || p.pos.x<1000)) {
    const players=game.sides.flat();
    const saved=players.map(p=>({...p}));
    deploy(game);
    prepare(game);
    players.forEach((p,i)=>{
        for(const key of ['hp','down','revived','medkit','utility','used','stun','mark','hurt','blind','slow']) {
            if(key in saved[i]) p[key]=saved[i][key];
        }
    });
} else if (!game.board) deploy(game);
else if (!props.game.board.opened) equip(props.game);
if (!props.game.board.devices) prepare(props.game);
const showMap = ref(true);
const speed = ref(4);
const paused = ref(false);
const clock = seconds => [Math.floor(seconds / 60), seconds % 60].map(n => String(n).padStart(2, '0')).join(':');
let remainder = 0;
let delay = 0;
let timer;
function step() {
    const g = props.game;
    if (paused.value || g.finished || document.hidden) return;
    if (g.result) {
        if (++delay >= 30) resume();
        return;
    }
    remainder += speed.value;
    while (remainder >= 10) {
        remainder -= 10;
        tick(g);
    }
}
onMounted(() => { timer = setInterval(step, 100); });
onUnmounted(() => clearInterval(timer));
function resume() {
    delay = 0;
    remainder = 0;
    nextRound(props.game);
}
function skip() {
    while (!props.game.result) tick(props.game);
}
</script>

<template>
    <div>
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs font-bold uppercase tracking-wider text-zinc-400">
            <span>Map {{ game.index+1 }}/{{ game.maps.length }} · {{ game.maps[game.index].map }} · Round {{ game.round }}</span>
            <span v-for="score in game.scores" :key="score.map">{{ score.map }} {{ score.left }}–{{ score.right }}</span>
        </div>
        <div class="my-6 grid grid-cols-[1fr_auto_1fr] items-center gap-2 text-center">
            <div v-for="(side,i) in game.sides" :key="i" :class="i ? 'order-last text-orange-300' : 'text-emerald-300'">
                <strong class="break-words">{{ i ? opponent : 'Your draft' }}</strong>
                <div class="text-4xl font-black">{{ i ? game.right : game.left }}</div>
                <div class="text-xs">{{ game.attack === i ? 'ATTACK' : 'DEFENSE' }} · {{ side.filter(p=>p.alive).length }} alive</div>
            </div>
            <div :class="game.planted ? 'text-red-400' : 'text-white'">
                <div class="text-xs font-bold">{{ game.result ? 'ROUND OVER' : paused ? 'PAUSED' : game.planted ? 'DEFUSER LIVE' : 'ACTION' }}</div>
                <div class="font-mono text-3xl font-black md:text-5xl">{{ clock(game.time) }}</div>
            </div>
        </div>
        <div class="h-1 overflow-hidden rounded bg-zinc-800">
            <div class="h-full" :class="game.planted ? 'bg-red-400' : 'bg-emerald-400'" :style="{width: game.time / (game.planted ? 45 : 180) * 100 + '%'}"></div>
        </div>
        <div class="py-3 text-center text-sm font-bold" aria-live="polite">
            {{ game.result || (game.action ? game.action.name + (game.planted ? ' disabling · ' : ' planting · ') + game.action.remaining + 's' : 'Round in progress') }}
        </div>
        <div class="mb-4 flex flex-wrap items-center justify-center gap-3">
            <button class="rounded-lg border border-zinc-600 px-3 py-2 text-sm" @click="showMap=!showMap">{{ showMap ? 'Hide 2D' : 'Show 2D' }}</button>
            <button v-if="game.finished" class="rounded-xl bg-emerald-400 px-5 py-3 font-black text-black" @click="$emit('finish')">Continue to results →</button>
            <template v-else>
                <button class="rounded-lg bg-white px-4 py-2 font-bold text-black" @click="paused = !paused">{{ paused ? 'Resume' : 'Pause' }}</button>
                <button v-for="n in [1,4,8,16,32]" :key="n" class="rounded-lg p-2" :class="speed===n ? 'bg-emerald-400 text-black' : 'bg-zinc-800'" @click="speed=n">{{ n }}×</button>
                <button class="text-sm underline" @click="game.result ? resume() : skip()">{{ game.result ? 'Next round' : 'Skip round' }}</button>
            </template>
        </div>
        <TacticalMap v-if="showMap" :game="game" :speed="speed" :paused="paused"/>
        <div class="grid gap-4 lg:grid-cols-[1fr_1.3fr_1fr]">
            <div v-for="(side,i) in game.sides" :key="i" :class="i ? 'lg:order-last text-orange-300' : 'text-emerald-300'">
                <div class="flex justify-between text-xs uppercase"><span>{{ i ? opponent : 'Your draft' }}</span><span>K / D</span></div>
                <div v-for="(p,j) in side" :key="j" class="flex justify-between border-b border-zinc-800 py-2 text-sm" :class="{'text-zinc-500': !p.alive}">
                    <span>{{ p.down ? '✚' : p.alive ? '●' : '×' }} {{ p.name }}
                        <small class="block" :class="p.down?'text-amber-300':'text-zinc-400'">
                            {{ p.down ? 'DBNO · '+p.down+'s' : p.alive ? p.hp+' / '+p.maxHp+' HP' : 'Out' }}
                            {{ p.aid ? (p.aid.revive?' · Reviving ':' · Healing ')+p.aid.left+'s' : '' }}
                        </small>
                    </span><span>{{ p.kills }} / {{ p.deaths }}</span>
                </div>
            </div>
            <div class="h-60 overflow-y-auto rounded-xl bg-zinc-950 p-4 text-sm">
                <p v-for="(entry,i) in game.log" :key="i" class="mb-2" :class="entry.side === 0 ? 'text-emerald-300' : entry.side === 1 ? 'text-orange-300' : 'text-zinc-300'">
                    <span class="mr-2 font-mono text-xs text-zinc-400">{{ entry.planted ? '◆ ' : '' }}{{ clock(entry.time) }}</span>{{ entry.text }}
                </p>
            </div>
        </div>
    </div>
</template>
