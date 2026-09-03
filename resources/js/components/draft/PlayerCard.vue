<script setup>
defineProps({
    player: {
        type: Object,
        required: true,
    },

    selected: {
        type: Boolean,
        default: false,
    },
});

defineEmits([
    'select',
]);
</script>

<template>
    <button
        type="button"
        class="w-full rounded-xl border p-4 text-left transition"
        :class="
            selected
                ? 'border-white bg-zinc-800'
                : 'border-zinc-800 bg-zinc-900 hover:border-zinc-600 hover:bg-zinc-800/70'
        "
        @click="$emit('select', player)"
    >
        <div
            class="flex items-start justify-between gap-4"
        >
            <div>
                <h3
                    class="text-lg font-semibold"
                >
                    {{ player.nickname }}
                </h3>

                <div
                    class="mt-2 flex flex-wrap gap-1.5"
                >
                    <span
                        v-for="role in player.eligible_roles"
                        :key="role.id"
                        class="rounded-md bg-zinc-800 px-2 py-1 text-xs text-zinc-300"
                    >
                        {{ role.name }}
                    </span>
                </div>
            </div>

            <div class="text-right">
                <p
                    class="text-xs uppercase text-zinc-500"
                >
                    Overall
                </p>

                <p
                    class="text-2xl font-bold"
                >
                    {{ player.overall_rating }}
                </p>
            </div>
        </div>

        <div
            class="mt-5 grid grid-cols-4 gap-2"
        >
            <div>
                <p class="text-xs text-zinc-500">
                    Entry
                </p>

                <p class="font-medium">
                    {{ player.ratings.entry ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-zinc-500">
                    Flex
                </p>

                <p class="font-medium">
                    {{ player.ratings.flex ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-zinc-500">
                    Support
                </p>

                <p class="font-medium">
                    {{ player.ratings.support ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-zinc-500">
                    IGL
                </p>

                <p class="font-medium">
                    {{ player.ratings.igl ?? '-' }}
                </p>
            </div>
        </div>
    </button>
</template>