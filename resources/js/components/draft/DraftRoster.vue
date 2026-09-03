<script setup>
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
});

defineEmits([
    'select-slot',
    'confirm',
]);

function playerCanFill(slot) {
    if (!props.selectedPlayer) {
        return true;
    }

    return props.selectedPlayer
        .eligible_roles
        .some(
            role =>
                role.slug ===
                slot.role.slug
        );
}
</script>

<template>
    <aside
        class="h-fit rounded-2xl border border-zinc-800 bg-zinc-900/50 p-5"
    >
        <div class="mb-5">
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

        <div class="space-y-2">
            <button
                v-for="slot in slots"
                :key="slot.id"
                type="button"
                class="w-full rounded-xl border p-4 text-left transition"
                :class="[
                    slot.filled
                        ? 'cursor-default border-zinc-800 bg-zinc-900'
                        : '',

                    !slot.filled &&
                    selectedSlot?.id === slot.id
                        ? 'border-white bg-zinc-800'
                        : '',

                    !slot.filled &&
                    selectedSlot?.id !== slot.id &&
                    playerCanFill(slot)
                        ? 'border-zinc-800 hover:border-zinc-600'
                        : '',

                    !slot.filled &&
                    !playerCanFill(slot)
                        ? 'cursor-not-allowed border-zinc-900 opacity-40'
                        : '',
                ]"
                :disabled="
                    slot.filled ||
                    !playerCanFill(slot)
                "
                @click="
                    $emit(
                        'select-slot',
                        slot
                    )
                "
            >
                <div
                    class="flex items-center justify-between gap-3"
                >
                    <div>
                        <p
                            class="text-xs uppercase text-zinc-500"
                        >
                            {{ slot.role.name }}
                        </p>

                        <p class="font-semibold">
                            {{ slot.name }}
                        </p>
                    </div>

                    <div class="text-right">
                        <template
                            v-if="slot.filled"
                        >
                            <p class="font-semibold">
                                {{
                                    slot.player
                                        .nickname
                                }}
                            </p>

                            <p
                                class="text-xs text-zinc-500"
                            >
                                {{
                                    slot.player
                                        .team
                                }}
                            </p>
                        </template>

                        <span
                            v-else
                            class="text-sm text-zinc-500"
                        >
                            Empty
                        </span>
                    </div>
                </div>
            </button>
        </div>

        <div
            v-if="selectedPlayer"
            class="mt-5 rounded-xl border border-zinc-800 bg-zinc-950 p-4"
        >
            <p
                class="text-xs uppercase text-zinc-500"
            >
                Selected player
            </p>

            <p
                class="mt-1 text-lg font-semibold"
            >
                {{ selectedPlayer.nickname }}
            </p>

            <p
                v-if="selectedSlot"
                class="mt-1 text-sm text-zinc-400"
            >
                →
                {{ selectedSlot.name }}
            </p>
        </div>

        <button
            type="button"
            class="mt-4 w-full rounded-xl bg-white px-5 py-3 font-bold text-black transition hover:bg-zinc-200 disabled:cursor-not-allowed disabled:opacity-30"
            :disabled="
                loading ||
                !selectedPlayer ||
                !selectedSlot
            "
            @click="$emit('confirm')"
        >
            Draft Player
        </button>
    </aside>
</template>