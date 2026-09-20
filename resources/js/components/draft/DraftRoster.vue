<script setup>
import { computed } from 'vue';
import { getPlayerRoleSlugs } from './playerRoles.js';

const props = defineProps({
    slots: {
        type: Array,
        required: true,
    },

    selectedSlot: {
        type: Object,
        default: null,
    },

    selectedPlayer: {
        type: Object,
        default: null,
    },

    loading: {
        type: Boolean,
        default: false,
    },

    coach: {
        type: Object,
        default: null,
    },
});

defineEmits([
    'select-slot',
    'confirm',
]);

const filledCount = computed(() => {
    return props.slots.filter(
        slot => slot.filled
    ).length;
});

function playerCanFill(slot) {
    if (!props.selectedPlayer) {
        return true;
    }

    if (!slot.role?.slug) {
        return false;
    }

    return getPlayerRoleSlugs(
        props.selectedPlayer
    ).includes(
        slot.role.slug
    );
}

function roleRating(slot) {
    if (!props.selectedPlayer) {
        return null;
    }

    return props.selectedPlayer
        .ratings?.[
            slot.role?.slug
        ] ?? null;
}

function slotClasses(slot) {
    if (slot.filled) {
        return [
            'cursor-default',
            'border-zinc-800',
            'bg-zinc-900',
        ];
    }

    if (
        props.selectedSlot?.id === slot.id
    ) {
        return [
            'border-white',
            'bg-zinc-800',
            'ring-1',
            'ring-white/30',
        ];
    }

    if (
        props.selectedPlayer &&
        playerCanFill(slot)
    ) {
        return [
            'border-emerald-500/40',
            'bg-emerald-500/5',
            'hover:border-emerald-400',
            'hover:bg-emerald-500/10',
        ];
    }

    if (
        props.selectedPlayer &&
        !playerCanFill(slot)
    ) {
        return [
            'cursor-not-allowed',
            'border-zinc-900',
            'bg-zinc-950/40',
            'opacity-35',
        ];
    }

    return [
        'border-zinc-800',
        'hover:border-zinc-600',
        'hover:bg-zinc-800/60',
    ];
}
</script>

<template>
    <aside
        class="h-fit rounded-2xl border border-zinc-800 bg-zinc-900/60 p-5"
    >
        <!-- HEADER -->
        <div
            class="mb-5 flex items-start justify-between"
        >
            <div>
                <p
                    class="text-xs font-semibold uppercase tracking-[0.2em] text-zinc-500"
                >
                    Your Team
                </p>

                <h2
                    class="mt-1 text-xl font-bold"
                >
                    Active Roster
                </h2>
            </div>

            <span
                class="rounded-lg border border-zinc-800 bg-zinc-950 px-2 py-1 text-xs font-semibold text-zinc-400"
            >
                {{ filledCount }}/5
            </span>
        </div>

        <!-- SLOTS -->
        <div class="space-y-2">
            <button
                v-for="slot in slots"
                :key="slot.id"
                type="button"
                class="w-full rounded-xl border p-4 text-left transition"
                :class="slotClasses(slot)"
                :disabled="
                    slot.filled ||
                    (
                        selectedPlayer &&
                        !playerCanFill(slot)
                    )
                "
                @click="
                    $emit(
                        'select-slot',
                        slot
                    )
                "
            >
                <div
                    class="flex items-center justify-between gap-4"
                >
                    <div>
                        <p
                            class="text-[10px] font-medium uppercase tracking-wider text-zinc-500"
                        >
                            {{
                                slot.role?.name
                                ?? 'Unknown'
                            }}
                        </p>

                        <p
                            class="mt-1 font-bold text-white"
                        >
                            {{ slot.name }}
                        </p>
                    </div>

                    <!-- FILLED -->
                    <div
                        v-if="slot.filled"
                        class="text-right"
                    >
                        <p
                            class="font-bold text-white"
                        >
                            {{
                                slot.player
                                    ?.nickname
                            }}
                        </p>

                        <p
                            class="mt-1 text-xs text-zinc-500"
                        >
                            {{
                                slot.player
                                    ?.team
                            }}
                        </p>
                    </div>

                    <!-- PLAYER CAN FILL -->
                    <div
                        v-else-if="
                            selectedPlayer &&
                            playerCanFill(slot)
                        "
                        class="text-right"
                    >
                        <p
                            class="text-xs font-semibold text-emerald-400"
                        >
                            Eligible
                        </p>

                        <p
                            v-if="
                                roleRating(slot)
                                !== null
                            "
                            class="mt-1 text-lg font-bold text-white"
                        >
                            {{
                                roleRating(slot)
                            }}
                        </p>
                    </div>

                    <!-- EMPTY -->
                    <span
                        v-else
                        class="text-sm text-zinc-600"
                    >
                        Empty
                    </span>
                </div>

                <div
                    class="my-5 border-t border-zinc-800"
                ></div>
                            
                <div>
                    <p
                        class="mb-2 text-[10px] font-semibold uppercase tracking-[0.2em] text-zinc-500"
                    >
                        Staff
                    </p>
                
                    <div
                        class="rounded-xl border border-zinc-800 bg-zinc-950/50 p-4"
                    >
                        <div
                            class="flex items-center justify-between gap-4"
                        >
                            <div>
                                <p
                                    class="text-[10px] uppercase text-zinc-500"
                                >
                                    Coach
                                </p>
                            
                                <p
                                    class="mt-1 font-bold"
                                >
                                    {{
                                        coach?.nickname
                                        ?? 'Empty'
                                    }}
                                </p>
                            </div>
                        
                            <div
                                v-if="coach"
                                class="text-right"
                            >
                                <p
                                    class="text-xs text-zinc-500"
                                >
                                    {{ coach.team }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </button>
        </div>

        <!-- SELECTED PLAYER -->
        <div
            v-if="selectedPlayer"
            class="mt-5 rounded-xl border border-zinc-800 bg-zinc-950 p-4"
        >
            <p
                class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500"
            >
                Selected Player
            </p>

            <div
                class="mt-2 flex items-center justify-between"
            >
                <div>
                    <p
                        class="font-bold text-white"
                    >
                        {{
                            selectedPlayer.nickname
                        }}
                    </p>

                    <p
                        v-if="selectedSlot"
                        class="mt-1 text-xs text-zinc-400"
                    >
                        →
                        {{ selectedSlot.name }}
                    </p>

                    <p
                        v-else
                        class="mt-1 text-xs text-zinc-500"
                    >
                        Select a valid slot
                    </p>
                </div>

                <div class="text-right">
                    <p
                        class="text-[10px] uppercase text-zinc-500"
                    >
                        OVR
                    </p>

                    <p
                        class="text-xl font-black"
                    >
                        {{
                            selectedPlayer
                                .overall_rating
                        }}
                    </p>
                </div>
            </div>
        </div>

        <!-- CONFIRM -->
        <button
            type="button"
            class="mt-4 w-full rounded-xl px-5 py-3.5 font-bold transition"
            :class="
                selectedPlayer &&
                selectedSlot &&
                !loading
                    ? 'bg-white text-black hover:bg-zinc-200'
                    : 'cursor-not-allowed bg-zinc-700 text-zinc-950'
            "
            :disabled="
                loading ||
                !selectedPlayer ||
                !selectedSlot
            "
            @click="$emit('confirm')"
        >
            <span v-if="loading">
                Drafting...
            </span>

            <span v-else-if="
                selectedPlayer &&
                selectedSlot
            ">
                Draft
                {{ selectedPlayer.nickname }}
            </span>

            <span v-else>
                Draft Player
            </span>
        </button>
    </aside>
</template>