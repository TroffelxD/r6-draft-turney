<script setup>
import { computed } from 'vue';
import { imageInfo } from '../floorPlans.js';
import { level } from '../mapGeometry.js';
const props=defineProps({floor:Number,plan:Object,compact:Boolean,live:Boolean,sites:Array,start:Number,route:Array});
defineEmits(['select','floor']);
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
                <g v-if="!live" role="button" tabindex="0" class="cursor-pointer" @click="$emit('select',r.id)" @keydown.enter="$emit('select',r.id)">
                    <rect :x="-r.name.length*3-4" y="-8" :width="r.name.length*6+8" height="16" rx="4" :fill="start===r.id||route.includes(r.id)?'#047967':'#192e42'" stroke="#52758a"/>
                    <text y="3" fill="white">{{ r.name }}</text>
                </g>
                <g v-if="sites.includes(r.id)" transform="translate(0 -19)" pointer-events="none">
                    <circle r="9" fill="#fdc548"/><text y="4" fill="#111827">{{ 'AB'[sites.indexOf(r.id)] }}</text>
                </g>
                <g v-for="id in r.links.filter(id=>level(id)!==floor)" :key="id" class="cursor-pointer" @click="$emit('floor',level(id))" :transform="'translate('+(id>r.id?10:-10)+' 16)'">
                    <circle r="7" fill="#155e75"/><text y="3" fill="white">{{ id>r.id?'↑':'↓' }}</text>
                </g>
            </g>
        </template>
    </g>
</template>
