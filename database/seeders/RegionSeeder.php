<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            [
                'name' => 'Europe',
                'code' => 'EU',
                'type' => 'historical',
                'valid_from' => 2017,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'North America',
                'code' => 'NA',
                'type' => 'historical',
                'valid_from' => 2017,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'Brazil',
                'code' => 'BR',
                'type' => 'historical',
                'valid_from' => 2017,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'Hispanic Latin America',
                'code' => 'LATAM_H',
                'type' => 'historical',
                'valid_from' => 2017,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'Japan',
                'code' => 'JP',
                'type' => 'historical',
                'valid_from' => 2017,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'South Korea',
                'code' => 'KR',
                'type' => 'historical',
                'valid_from' => 2017,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'Asia',
                'code' => 'ASIA',
                'type' => 'historical',
                'valid_from' => 2019,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'Oceania',
                'code' => 'OCE',
                'type' => 'historical',
                'valid_from' => 2019,
                'valid_until' => 2025,
                'is_current' => false,
            ],

            [
                'name' => 'MENA',
                'code' => 'MENA',
                'type' => 'historical',
                'valid_from' => 2023,
                'valid_until' => 2025,
                'is_current' => false,
            ],
        ];

        foreach ($regions as $region) {
            Region::updateOrCreate(
                ['code' => $region['code']],
                $region
            );
        }

        /*
         * Current 2026 regions
         */

        Region::updateOrCreate(
            ['code' => 'NAL'],
            [
                'name' => 'North America League',
                'type' => 'current',
                'valid_from' => 2026,
                'valid_until' => null,
                'is_current' => true,
            ]
        );

        Region::updateOrCreate(
            ['code' => 'SAL'],
            [
                'name' => 'South America League',
                'type' => 'current',
                'valid_from' => 2026,
                'valid_until' => null,
                'is_current' => true,
            ]
        );

        Region::updateOrCreate(
            ['code' => 'EML'],
            [
                'name' => 'Europe & Middle East League',
                'type' => 'current',
                'valid_from' => 2026,
                'valid_until' => null,
                'is_current' => true,
            ]
        );

        Region::updateOrCreate(
            ['code' => 'APL'],
            [
                'name' => 'Asia Pacific League',
                'type' => 'current',
                'valid_from' => 2026,
                'valid_until' => null,
                'is_current' => true,
            ]
        );

        Region::updateOrCreate(
            ['code' => 'CNL'],
            [
                'name' => 'CN League',
                'type' => 'current',
                'valid_from' => 2026,
                'valid_until' => null,
                'is_current' => true,
            ]
        );

        /*
         * APL subdivisions
         */

        $apl = Region::where('code', 'APL')->firstOrFail();

        $subregions = [
            [
                'name' => 'APAC North',
                'code' => 'APAC_NORTH',
            ],
            [
                'name' => 'Asia',
                'code' => 'APL_ASIA',
            ],
            [
                'name' => 'Oceania',
                'code' => 'APL_OCE',
            ],
        ];

        foreach ($subregions as $subregion) {
            Region::updateOrCreate(
                ['code' => $subregion['code']],
                [
                    ...$subregion,
                    'parent_id' => $apl->id,
                    'type' => 'subregion',
                    'valid_from' => 2026,
                    'valid_until' => null,
                    'is_current' => true,
                ]
            );
        }
    }
}