<script setup>
import RosterImage from './RosterImage.vue';
import { computed } from 'vue';

const props = defineProps({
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

const eligibleRoleSlugs = computed(() => {
    return props.player.eligible_roles?.map(
        role => role.slug
    ) ?? [];
});

function isEligible(role) {
    return eligibleRoleSlugs.value.includes(
        role
    );
}

function ratingClass(rating) {
    if (rating === null || rating === undefined) {
        return 'text-zinc-500';
    }

    if (rating >= 95) {
        return 'text-emerald-400';
    }

    if (rating >= 85) {
        return 'text-green-300';
    }

    if (rating >= 75) {
        return 'text-yellow-300';
    }

    if (rating >= 65) {
        return 'text-orange-300';
    }

    return 'text-red-300';
}
</script>

<template>
    <button
        type="button"
        class="group relative w-full rounded-2xl border p-5 text-left transition-all duration-200"
        :class="
            selected
                ? 'border-white bg-zinc-800 shadow-lg shadow-black/20'
                : 'border-zinc-800 bg-zinc-900 hover:-translate-y-0.5 hover:border-zinc-600 hover:bg-zinc-800/80'
        "
        @click="$emit('select', player)"
    >
        <RosterImage :src="player.portrait_url" :name="player.nickname" class="mb-4 flex h-32 w-full" />
        <!-- SELECTED -->
        <div
            v-if="selected"
            class="absolute right-3 top-3 rounded-full bg-white px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-black"
        >
            Selected
        </div>

        <!-- HEADER -->
        <div
            class="flex items-start justify-between gap-5"
        >
            <div>
                <h3
                    class="text-xl font-bold tracking-tight text-white"
                >
                    {{ player.nickname }}
                </h3>
                <p v-if="player.historical_role?.primary" class="mt-1 text-xs text-zinc-300">
                    {{ player.role_source === 'profile' ? 'Profile' : 'Season' }} ·
                    {{ [player.historical_role.primary, player.historical_role.secondary].filter(Boolean).join(' / ').toUpperCase() }}
                </p>
                <p v-if="player.draft_role" class="mt-1 text-xs text-zinc-400">
                    Suggested slot · {{ player.draft_role.toUpperCase() }}
                </p>

                <div
                    class="mt-2 flex flex-wrap gap-2"
                >
                    <span
                        v-for="role in player.eligible_roles"
                        :key="role.id"
                        class="rounded-md border border-zinc-700 bg-zinc-800 px-2 py-1 text-[11px] font-semibold uppercase tracking-wide text-zinc-300"
                    >
                        {{ role.name }}
                    </span>

                    <span
                        v-if="player.historical_role?.is_igl"
                        class="rounded-md border border-blue-500/30 bg-blue-500/10 px-2 py-1 text-[11px] font-semibold uppercase tracking-wide text-blue-300"
                    >
                        IGL
                    </span>
                </div>
            </div>

            <div class="text-right">
                <p
                    class="text-[10px] font-medium uppercase tracking-wider text-zinc-500"
                >
                    Overall
                </p>

                <p
                    class="mt-1 text-3xl font-black"
                    :class="
                        ratingClass(
                            player.overall_rating
                        )
                    "
                >
                    {{
                        player.overall_rating
                            ?? '-'
                    }}
                </p>
            </div>
        </div>

        <!-- ROLE RATINGS -->
        <div
            class="mt-6 grid grid-cols-4 gap-2"
        >
            <div
                class="rounded-lg border p-2"
                :class="
                    isEligible('entry')
                        ? 'border-zinc-600 bg-zinc-800'
                        : 'border-zinc-800 bg-zinc-950/40 opacity-50'
                "
            >
                <p
                    class="text-[10px] uppercase tracking-wide text-zinc-500"
                >
                    Entry
                </p>

                <p
                    class="mt-1 text-lg font-bold"
                    :class="
                        ratingClass(
                            player.ratings?.entry
                        )
                    "
                >
                    {{
                        player.ratings?.entry
                            ?? '-'
                    }}
                </p>
            </div>

            <div
                class="rounded-lg border p-2"
                :class="
                    isEligible('flex')
                        ? 'border-zinc-600 bg-zinc-800'
                        : 'border-zinc-800 bg-zinc-950/40 opacity-50'
                "
            >
                <p
                    class="text-[10px] uppercase tracking-wide text-zinc-500"
                >
                    Flex
                </p>

                <p
                    class="mt-1 text-lg font-bold"
                    :class="
                        ratingClass(
                            player.ratings?.flex
                        )
                    "
                >
                    {{
                        player.ratings?.flex
                            ?? '-'
                    }}
                </p>
            </div>

            <div
                class="rounded-lg border p-2"
                :class="
                    isEligible('support')
                        ? 'border-zinc-600 bg-zinc-800'
                        : 'border-zinc-800 bg-zinc-950/40 opacity-50'
                "
            >
                <p
                    class="text-[10px] uppercase tracking-wide text-zinc-500"
                >
                    Support
                </p>

                <p
                    class="mt-1 text-lg font-bold"
                    :class="
                        ratingClass(
                            player.ratings?.support
                        )
                    "
                >
                    {{
                        player.ratings?.support
                            ?? '-'
                    }}
                </p>
            </div>

            <div
                class="rounded-lg border p-2"
                :class="
                    isEligible('igl')
                        ? 'border-zinc-600 bg-zinc-800'
                        : 'border-zinc-800 bg-zinc-950/40 opacity-50'
                "
            >
                <p
                    class="text-[10px] uppercase tracking-wide text-zinc-500"
                >
                    IGL
                </p>

                <p
                    class="mt-1 text-lg font-bold"
                    :class="
                        ratingClass(
                            player.ratings?.igl
                        )
                    "
                >
                    {{
                        player.ratings?.igl
                            ?? '-'
                    }}
                </p>
            </div>
        </div>

        <!-- HISTORICAL ROLE -->
        <div
            v-if="
                player.historical_role?.primary ||
                player.historical_role?.secondary
            "
            class="mt-4 border-t border-zinc-800 pt-3 text-xs text-zinc-500"
        >
            Historical:

            <span
                v-if="player.historical_role.primary"
                class="text-zinc-300"
            >
                {{ player.historical_role.primary }}
            </span>

            <span
                v-if="
                    player.historical_role.secondary
                "
            >
                /
                <span class="text-zinc-300">
                    {{
                        player.historical_role.secondary
                    }}
                </span>
            </span>
        </div>
    </button>
</template>