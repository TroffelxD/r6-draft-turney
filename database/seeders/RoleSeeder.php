<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $draftRoles = [
            [
                'name' => 'Entry',
                'slug' => 'entry',
                'type' => 'draft',
                'description' => 'Primary entry and first-contact role.',
            ],
            [
                'name' => 'Flex',
                'slug' => 'flex',
                'type' => 'draft',
                'description' => 'Flexible role capable of adapting to team needs.',
            ],
            [
                'name' => 'Support',
                'slug' => 'support',
                'type' => 'draft',
                'description' => 'Utility, support and execute-focused role.',
            ],
            [
                'name' => 'IGL',
                'slug' => 'igl',
                'type' => 'draft',
                'description' => 'In-game leader role.',
            ],
        ];

        $gameRoles = [
            'Entry',
            'Fragger',
            'Flex',
            'Support',
            'Hard Breach',
            'Soft Breach',
            'Intel',
            'Vertical',
            'Anchor',
            'Roamer',
            'Anti-Entry',
        ];

        foreach ($draftRoles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }

        foreach ($gameRoles as $name) {
            Role::updateOrCreate(
                ['slug' => str($name)->slug()],
                [
                    'name' => $name,
                    'slug' => str($name)->slug(),
                    'type' => 'game',
                ]
            );
        }
    }
}