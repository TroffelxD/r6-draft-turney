<script setup>
import { computed } from 'vue';
import { imageInfo } from '../floorPlans.js';
import { level } from '../mapGeometry.js';
const props=defineProps({floor:Number,plan:Object,compact:Boolean,live:Boolean,sites:Array,start:Number,route:Array});
defineEmits(['select','floor','hatch','panel']);
const here=p=>level(p.low)===props.floor||level(p.high)===props.floor;
const at=p=>level(p.low)===props.floor?p.bottom:p.top;
const other=p=>level(p.low)===props.floor?level(p.high):level(p.low);
const stairs=computed(()=>props.plan.stairs.filter(here));
const hatches=computed(()=>props.plan.hatches.filter(here));
const walls=computed(()=>props.plan.panels.filter(p=>level(p.id)===props.floor));
const translate=p=>'translate('+p.x+' '+p.y+')';
function stairLabel(s){
    const p=at(s);
    const overlap=stairs.value.some(t=>t!==s && Math.abs(at(t).x-p.x)<25 && Math.abs(at(t).y-p.y)<15);
    return translate(p)+(overlap?' translate('+(other(s)>props.floor?13:-13)+' 0)':'');
}
const img=computed(()=>imageInfo(props.plan,props.floor));
const rooms=computed(()=>props.plan.rooms.filter(r=>level(r.id)===props.floor));
const lines=computed(()=>(props.route??[]).slice(1).flatMap((b,i)=>{
    const a=props.route[i],p=props.plan;
    if(level(a)!==props.floor || level(b)!==props.floor)return [];
    return [[p.rooms[a],...(p.via[a+'-'+b]??[]),p.rooms[b]].map(v=>v.x+','+v.y).join(' ')];
}));
</script>
<template>
    <g>
        <image :href="'/maps/'+img.file+'.png'" :x="img.x" :y="img.y" :width="img.w" :height="img.h"/>
        <template v-if="!compact">
            <polyline v-for="line in lines" :key="line" :points="line" stroke="#38e6ce" stroke-width="3" fill="none"/>
            <g v-for="r in rooms" :key="r.id" :transform="'translate('+r.x+' '+r.y+')'" text-anchor="middle" font-size="10" font-weight="bold">
                <g v-if="!live" :transform="/^(S|H|EXT)\d+$/.test(r.name)?'translate(0 18)':''" role="button" tabindex="0" class="cursor-pointer" @click="$emit('select',r.id)" @keydown.enter="$emit('select',r.id)">
                    <rect :x="-r.name.length*3-4" y="-8" :width="r.name.length*6+8" height="16" rx="4" :fill="start===r.id||route.includes(r.id)?'#047967':'#192e42'" stroke="#52758a"/>
                    <text y="3" fill="white">{{ r.name }}</text>
                </g>
                <g v-if="sites.includes(r.id)" transform="translate(0 -19)" pointer-events="none">
                    <circle r="9" fill="#fdc548"/><text y="4" fill="#111827">{{ 'AB'[sites.indexOf(r.id)] }}</text>
                </g>
            </g>
            <g v-for="s in stairs" :key="'s'+s.low" :transform="stairLabel(s)" role="button" tabindex="0" class="cursor-pointer"
               @click="$emit('floor',other(s))" @keydown.enter="$emit('floor',other(s))">
                <title>{{ s.exterior?'Exterior access':'Stairs' }} · {{ plan.floors[other(s)] }}</title>
                <rect x="-12" y="-7" width="24" height="14" rx="4" fill="#0c4059" stroke="#75dafb"/>
                <text y="3" font-size="9" fill="#cdf2ff" text-anchor="middle">{{ s.exterior?'EXT':(other(s)>floor?'↑':'↓')+plan.floors[other(s)] }}</text>
            </g>
            <g v-for="h in hatches" :key="'h'+h.low" :transform="translate(at(h))" :class="live?'':'cursor-pointer'" :role="live?'img':'button'" :tabindex="live?-1:0"
               @click="!live && $emit('hatch',h.low)" @keydown.enter="!live && $emit('hatch',h.low)">
                <title>{{ h.open?'Open hatch':'Closed hatch' }} · {{ plan.floors[level(h.high)] }} ↓ {{ plan.floors[level(h.low)] }}</title>
                <rect x="-8" y="-8" width="16" height="16" rx="2" fill="#14202c" :stroke="h.open?'#52ffc2':'#ffd05b'" stroke-width="2"/>
                <text y="4" font-size="12" text-anchor="middle" :fill="h.open?'#52ffc2':'#ffd05b'">{{ h.open?'↓':'▧' }}</text>
            </g>
            <g v-for="p in live?[]:walls" :key="p.code" :transform="translate(p)+' rotate('+(p.vertical?0:90)+')'" role="button" tabindex="0" class="cursor-pointer"
               @click="$emit('panel',p.code)" @keydown.enter="$emit('panel',p.code)">
                <title>{{ p.exterior?'Exterior':'Interior' }} · {{ p.open?'Close breach':'Open breach' }}</title>
                <path d="M0 -9V9" stroke="transparent" stroke-width="10"/>
                <path :d="p.open?'M-4 -9H4 M-4 9H4':'M0 -9V9'" :stroke="p.open?'#52ffc2':'#ffb83d'" stroke-width="4" :stroke-dasharray="p.open?'none':'5 1'"/>
            </g>
        </template>
    </g>
</template>
