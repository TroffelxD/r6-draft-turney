<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    src: String,
    name: String,
    logo: Boolean,
});

const failed = ref(null);
const image = computed(() => {
    if (!props.src || props.src === failed.value) return null;
    const trusted = ['https://cdn.siege.gg/', 'https://static-esports.ubisoft.com/esports-platform/common/'];
    return trusted.some(prefix => props.src.startsWith(prefix)) ? props.src : null;
});
const initials = computed(() => (props.name || '?').trim().slice(0, 2).toUpperCase());
</script>

<template>
    <span aria-hidden="true" class="items-center justify-center overflow-hidden rounded-xl bg-gradient-to-b from-zinc-800 to-zinc-950 text-lg font-black text-zinc-400">
        <img
            v-if="image"
            :key="image"
            :src="image"
            alt=""
            referrerpolicy="no-referrer"
            class="size-full object-contain"
            :class="logo ? 'p-1' : 'object-bottom'"
            @error="failed = $event.target.getAttribute('src')"
        />
        <span v-else-if="logo" title="Team initials" class="grid size-full place-items-center bg-zinc-700 text-sm font-bold text-white [clip-path:polygon(10%_8%,90%_8%,90%_68%,50%_96%,10%_68%)]">{{ initials }}</span>
        <span v-else class="grid size-full place-items-center bg-radial from-zinc-700/50 to-transparent">
            {{ initials }}
        </span>
    </span>
</template>
