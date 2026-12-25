<script setup>
import RosterImage from './RosterImage.vue';
import { computed } from 'vue';

const props = defineProps({
    slots: {
        type: Array,
        default: () => [],
    },

    coach: {
        type: Object,
        default: null,
    },

    substitutes: {
        type: Array,
        default: () => [],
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

const emit = defineEmits([
    'select-slot',
    'confirm',
]);

const canConfirm = computed(() => {
    return (
        props.selectedPlayer !== null &&
        props.selectedSlot !== null &&
        !props.loading
    );
});

function getSlotRoleSlug(slot) {
    return (
        slot?.required_role?.slug ??
        slot?.requiredRole?.slug ??
        slot?.role?.slug ??
        slot?.role_slug ??
        null
    );
}

function getSlotRoleName(slot) {
    return (
        slot?.required_role?.name ??
        slot?.requiredRole?.name ??
        slot?.role?.name ??
        slot?.name ??
        'Unknown'
    );
}

function getPickedPlayer(slot) {
    return (
        slot?.player ??
        slot?.pick?.player ??
        slot?.pick?.event_team_player ??
        slot?.draft_pick?.player ??
        null
    );
}

function getPickedPlayerName(slot) {
    const player =
        getPickedPlayer(slot);

    return (
        player?.nickname ??
        player?.player?.nickname ??
        slot?.player_name ??
        null
    );
}

function getPickedPlayerRating(slot) {
    const player =
        getPickedPlayer(slot);

    return (
        player?.overall_rating ??
        slot?.overall_rating ??
        null
    );
}

function slotIsFilled(slot) {
    return (
        Boolean(slot?.filled) ||
        Boolean(slot?.pick) ||
        Boolean(slot?.draft_pick) ||
        Boolean(
            getPickedPlayerName(slot)
        )
    );
}

function getPlayerRoleSlugs(player) {
    if (!player) {
        return [];
    }

    const roles = [];

    /*
     * Rollen aus Backend.
     */
    for (
        const role
        of player.eligible_roles ?? []
    ) {
        if (role?.slug) {
            roles.push(
                role.slug
            );
        }
    }

    /*
     * Zusätzlich zwei beste
     * Role-Ratings.
     *
     * Entspricht aktuell unserem
     * Backend-Validator.
     */
    const ratingRoles = [
        {
            slug: 'entry',
            rating:
                player.ratings?.entry,
        },
        {
            slug: 'flex',
            rating:
                player.ratings?.flex,
        },
        {
            slug: 'support',
            rating:
                player.ratings?.support,
        },
        {
            slug: 'igl',
            rating:
                player.ratings?.igl,
        },
    ]
        .filter(
            role =>
                role.rating !== null &&
                role.rating !== undefined
        )
        .sort(
            (a, b) =>
                b.rating - a.rating
        )
        .slice(
            0,
            2
        )
        .map(
            role => role.slug
        );

    roles.push(
        ...ratingRoles
    );

    if (
        player.historical_role
            ?.is_igl
    ) {
        roles.push(
            'igl'
        );
    }

    return [
        ...new Set(roles),
    ];
}

function playerCanFillSlot(
    player,
    slot
) {
    if (!player) {
        return false;
    }

    if (slotIsFilled(slot)) {
        return false;
    }

    const roleSlug =
        getSlotRoleSlug(slot);

    if (!roleSlug) {
        return false;
    }

    return getPlayerRoleSlugs(
        player
    ).includes(
        roleSlug
    );
}

function slotIsSelected(slot) {
    return (
        props.selectedSlot?.id ===
        slot.id
    );
}

function selectSlot(slot) {
    if (
        props.loading ||
        slotIsFilled(slot) ||
        !props.selectedPlayer
    ) {
        return;
    }

    if (
        !playerCanFillSlot(
            props.selectedPlayer,
            slot
        )
    ) {
        return;
    }

    emit(
        'select-slot',
        slot
    );
}

function selectedPlayerRating(
    slot
) {
    if (!props.selectedPlayer) {
        return null;
    }

    const role =
        getSlotRoleSlug(slot);

    if (!role) {
        return null;
    }

    return (
        props.selectedPlayer
            ?.ratings?.[role]
        ?? null
    );
}

function ratingClass(rating) {
    if (
        rating === null ||
        rating === undefined
    ) {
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
    <aside
        class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-5"
    >
        <!-- ACTIVE ROSTER -->

        <div
            class="flex items-center justify-between"
        >
            <div>
                <p
                    class="text-[10px] font-bold uppercase tracking-[0.25em] text-zinc-500"
                >
                    Your Team
                </p>

                <h2
                    class="mt-1 text-xl font-black"
                >
                    Active Roster
                </h2>
            </div>

            <div
                class="rounded-lg border border-zinc-800 bg-zinc-950 px-3 py-2"
            >
                <span
                    class="text-xs font-bold text-zinc-400"
                >
                    {{
                        slots.filter(
                            slot =>
                                slotIsFilled(
                                    slot
                                )
                        ).length
                    }}
                    / 5
                </span>
            </div>
        </div>

        <div
            class="mt-5 space-y-2"
        >
            <button
                v-for="slot in slots"
                :key="slot.id"
                type="button"
                class="w-full rounded-xl border p-4 text-left transition"
                :class="[
                    slotIsFilled(slot)
                        ? 'cursor-default border-zinc-800 bg-zinc-950/70'
                        : '',

                    !slotIsFilled(slot) &&
                    slotIsSelected(slot)
                        ? 'border-white bg-zinc-800 ring-1 ring-white/20'
                        : '',

                    !slotIsFilled(slot) &&
                    !slotIsSelected(slot) &&
                    playerCanFillSlot(
                        selectedPlayer,
                        slot
                    )
                        ? 'border-zinc-600 bg-zinc-900 hover:border-zinc-400 hover:bg-zinc-800'
                        : '',

                    !slotIsFilled(slot) &&
                    !playerCanFillSlot(
                        selectedPlayer,
                        slot
                    )
                        ? 'cursor-not-allowed border-zinc-800 bg-zinc-950/30 opacity-60'
                        : '',
                ]"
                :disabled="
                    loading ||
                    slotIsFilled(slot) ||
                    !playerCanFillSlot(
                        selectedPlayer,
                        slot
                    )
                "
                @click="
                    selectSlot(slot)
                "
            >
                <div
                    class="flex items-center justify-between gap-4"
                >
                    <div
                        class="min-w-0"
                    >
                        <p
                            class="text-[10px] font-bold uppercase tracking-wider text-zinc-500"
                        >
                            {{
                                getSlotRoleName(
                                    slot
                                )
                            }}
                        </p>

                        <p
                            v-if="
                                slotIsFilled(
                                    slot
                                )
                            "
                            class="mt-1 truncate font-black text-white"
                        >
                            <RosterImage :src="getPickedPlayer(slot)?.portrait_url" :name="getPickedPlayerName(slot)" class="mr-2 inline-flex size-8 align-middle" />
                            {{
                                getPickedPlayerName(
                                    slot
                                )
                            }}
                        </p>

                        <p
                            v-else-if="
                                slotIsSelected(
                                    slot
                                ) &&
                                selectedPlayer
                            "
                            class="mt-1 truncate font-black text-white"
                        >
                            <RosterImage :src="selectedPlayer.portrait_url" :name="selectedPlayer.nickname" class="mr-2 inline-flex size-8 align-middle" />
                            {{
                                selectedPlayer.nickname
                            }}
                        </p>

                        <p
                            v-else
                            class="mt-1 text-sm text-zinc-600"
                        >
                            Empty
                        </p>
                    </div>

                    <div
                        class="shrink-0 text-right"
                    >
                        <template
                            v-if="
                                slotIsFilled(
                                    slot
                                )
                            "
                        >
                            <p
                                class="text-[9px] uppercase text-zinc-600"
                            >
                                OVR
                            </p>

                            <p
                                class="font-black"
                                :class="
                                    ratingClass(
                                        getPickedPlayerRating(
                                            slot
                                        )
                                    )
                                "
                            >
                                {{
                                    getPickedPlayerRating(
                                        slot
                                    )
                                    ?? '-'
                                }}
                            </p>
                        </template>

                        <template
                            v-else-if="
                                selectedPlayer &&
                                playerCanFillSlot(
                                    selectedPlayer,
                                    slot
                                )
                            "
                        >
                            <p
                                class="text-[9px] uppercase text-zinc-600"
                            >
                                Role
                            </p>

                            <p
                                class="font-black"
                                :class="
                                    ratingClass(
                                        selectedPlayerRating(
                                            slot
                                        )
                                    )
                                "
                            >
                                {{
                                    selectedPlayerRating(
                                        slot
                                    )
                                    ?? '-'
                                }}
                            </p>
                        </template>
                    </div>
                </div>
            </button>
        </div>

        <!-- PLAYER CONFIRM -->

        <button
            v-if="selectedPlayer"
            type="button"
            class="mt-5 w-full rounded-xl px-5 py-3.5 font-black transition"
            :class="
                canConfirm
                    ? 'bg-white text-black hover:bg-zinc-200'
                    : 'cursor-not-allowed bg-zinc-800 text-zinc-600'
            "
            :disabled="
                !canConfirm
            "
            @click="
                emit('confirm')
            "
        >
            <span
                v-if="loading"
            >
                Drafting...
            </span>

            <span
                v-else-if="
                    selectedSlot
                "
            >
                Draft
                {{ selectedPlayer.nickname }}
            </span>

            <span
                v-else
            >
                Select Role
            </span>
        </button>

        <!-- STAFF -->

        <div
            class="my-6 border-t border-zinc-800"
        ></div>

        <div>
            <div
                class="flex items-center justify-between"
            >
                <p
                    class="text-[10px] font-bold uppercase tracking-[0.2em] text-zinc-500"
                >
                    Staff
                </p>

                <span
                    v-if="coach"
                    class="text-[10px] font-bold uppercase text-emerald-400"
                >
                    Filled
                </span>
            </div>

            <div
                class="mt-2 rounded-xl border border-zinc-800 bg-zinc-950/60 p-4"
            >
                <div
                    class="flex items-center justify-between gap-4"
                >
                    <div
                        class="min-w-0"
                    >
                        <p
                            class="text-[10px] uppercase tracking-wider text-zinc-500"
                        >
                            Coach
                        </p>

                        <p
                            class="mt-1 truncate font-black"
                            :class="
                                coach
                                    ? 'text-white'
                                    : 'text-zinc-600'
                            "
                        >
                            {{
                                coach?.nickname
                                ?? 'Empty'
                            }}
                        </p>

                        <p
                            v-if="coach?.event"
                            class="mt-1 truncate text-xs text-zinc-600"
                        >
                            {{ coach.event }}
                        </p>
                    </div>

                    <div
                        v-if="coach"
                        class="shrink-0 text-right"
                    >
                        <p
                            class="text-[9px] uppercase text-zinc-600"
                        >
                            Team
                        </p>

                        <p
                            class="mt-1 max-w-[100px] truncate text-xs font-semibold text-zinc-400"
                        >
                            {{ coach.team }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- BENCH -->

        <div
            class="my-6 border-t border-zinc-800"
        ></div>

        <div>
            <div
                class="flex items-center justify-between"
            >
                <p
                    class="text-[10px] font-bold uppercase tracking-[0.2em] text-zinc-500"
                >
                    Bench
                </p>

                <span
                    class="text-[10px] font-bold text-zinc-600"
                >
                    {{
                        substitutes.length
                    }}
                    / 2
                </span>
            </div>

            <div
                class="mt-2 space-y-2"
            >
                <!-- SUB 1 -->

                <div
                    class="rounded-xl border border-zinc-800 bg-zinc-950/60 p-4"
                >
                    <div
                        class="flex items-center justify-between gap-4"
                    >
                        <div
                            class="min-w-0"
                        >
                            <p
                                class="text-[10px] uppercase tracking-wider text-zinc-500"
                            >
                                Substitute 1
                            </p>

                            <p
                                class="mt-1 truncate font-black"
                                :class="
                                    substitutes[0]
                                        ? 'text-white'
                                        : 'text-zinc-600'
                                "
                            >
                                {{
                                    substitutes[0]
                                        ?.nickname
                                    ?? 'Empty'
                                }}
                            </p>

                            <p
                                v-if="
                                    substitutes[0]
                                        ?.team
                                "
                                class="mt-1 truncate text-xs text-zinc-600"
                            >
                                {{
                                    substitutes[0]
                                        .team
                                }}
                            </p>
                        </div>

                        <div
                            v-if="
                                substitutes[0]
                            "
                            class="shrink-0 text-right"
                        >
                            <p
                                class="text-[9px] uppercase text-zinc-600"
                            >
                                OVR
                            </p>

                            <p
                                class="font-black"
                                :class="
                                    ratingClass(
                                        substitutes[0]
                                            ?.overall_rating
                                    )
                                "
                            >
                                {{
                                    substitutes[0]
                                        ?.overall_rating
                                    ?? '-'
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- SUB 2 -->

                <div
                    class="rounded-xl border border-zinc-800 bg-zinc-950/60 p-4"
                >
                    <div
                        class="flex items-center justify-between gap-4"
                    >
                        <div
                            class="min-w-0"
                        >
                            <p
                                class="text-[10px] uppercase tracking-wider text-zinc-500"
                            >
                                Substitute 2
                            </p>

                            <p
                                class="mt-1 truncate font-black"
                                :class="
                                    substitutes[1]
                                        ? 'text-white'
                                        : 'text-zinc-600'
                                "
                            >
                                {{
                                    substitutes[1]
                                        ?.nickname
                                    ?? 'Empty'
                                }}
                            </p>

                            <p
                                v-if="
                                    substitutes[1]
                                        ?.team
                                "
                                class="mt-1 truncate text-xs text-zinc-600"
                            >
                                {{
                                    substitutes[1]
                                        .team
                                }}
                            </p>
                        </div>

                        <div
                            v-if="
                                substitutes[1]
                            "
                            class="shrink-0 text-right"
                        >
                            <p
                                class="text-[9px] uppercase text-zinc-600"
                            >
                                OVR
                            </p>

                            <p
                                class="font-black"
                                :class="
                                    ratingClass(
                                        substitutes[1]
                                            ?.overall_rating
                                    )
                                "
                            >
                                {{
                                    substitutes[1]
                                        ?.overall_rating
                                    ?? '-'
                                }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </aside>
</template>