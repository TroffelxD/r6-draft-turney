<?php

namespace Database\Seeders;

use App\Models\DraftSlot;
use App\Models\Role;
use Illuminate\Database\Seeder;
use RuntimeException;

class DraftSlotSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::query()
            ->whereIn(
                'slug',
                [
                    'entry',
                    'flex',
                    'support',
                    'igl',
                ]
            )
            ->get()
            ->keyBy('slug');

        foreach (
            ['entry', 'flex', 'support', 'igl']
            as $slug
        ) {
            if (!isset($roles[$slug])) {
                throw new RuntimeException(
                    "Missing draft role: {$slug}"
                );
            }
        }

        $slots = [
            [
                'name' =>
                    'Entry 1',

                'slug' =>
                    'entry_1',

                'role' =>
                    'entry',

                'sort_order' =>
                    1,
            ],

            [
                'name' =>
                    'Entry 2',

                'slug' =>
                    'entry_2',

                'role' =>
                    'entry',

                'sort_order' =>
                    2,
            ],

            [
                'name' =>
                    'Flex',

                'slug' =>
                    'flex',

                'role' =>
                    'flex',

                'sort_order' =>
                    3,
            ],

            [
                'name' =>
                    'Support',

                'slug' =>
                    'support',

                'role' =>
                    'support',

                'sort_order' =>
                    4,
            ],

            [
                'name' =>
                    'IGL',

                'slug' =>
                    'igl',

                'role' =>
                    'igl',

                'sort_order' =>
                    5,
            ],
        ];

        foreach ($slots as $slot) {
            DraftSlot::updateOrCreate(
                [
                    'slug' =>
                        $slot['slug'],
                ],
                [
                    'name' =>
                        $slot['name'],

                    'required_role_id' =>
                        $roles[
                            $slot['role']
                        ]->id,

                    'sort_order' =>
                        $slot['sort_order'],
                ]
            );
        }
    }
}