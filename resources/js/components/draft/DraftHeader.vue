<script setup>
defineProps({
    draft: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <header
        class="mb-8 flex flex-col gap-5 border-b border-zinc-800 pb-6 md:flex-row md:items-end md:justify-between"
    >
        <div>
            <p
                class="mb-2 text-xs font-semibold uppercase tracking-[0.3em] text-zinc-500"
            >
                Rainbow Six Siege
            </p>

            <h1
                class="text-3xl font-bold tracking-tight md:text-4xl"
            >
                Historical Draft
            </h1>
        </div>

        <div
            class="flex flex-wrap gap-3"
        >
            <div
                class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-3"
            >
                <p
                    class="text-xs uppercase text-zinc-500"
                >
                    Difficulty
                </p>

                <p
                    class="font-semibold capitalize"
                >
                    {{ draft.difficulty }}
                </p>
            </div>

            <div
                class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-3"
            >
                <p
                    class="text-xs uppercase text-zinc-500"
                >
                    Round
                </p>

                <p class="font-semibold">
                    {{ draft.round }} / 5
                </p>
            </div>

            <div
                class="rounded-xl border border-zinc-800 bg-zinc-900 px-4 py-3"
            >
                <p
                    class="text-xs uppercase text-zinc-500"
                >
                    Rerolls
                </p>

                <p class="font-semibold">
                    {{ draft.rerolls_remaining }}
                    /
                    {{ draft.max_rerolls }}
                </p>
            </div>
        </div>
    </header>
</template>