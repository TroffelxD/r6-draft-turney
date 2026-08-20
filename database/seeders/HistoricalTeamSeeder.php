<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Region;
use App\Models\Team;
use Illuminate\Database\Seeder;

class HistoricalTeamSeeder extends Seeder
{
    public function run(): void
    {
        $europe = Region::where('code', 'EU')->firstOrFail();
        $northAmerica = Region::where('code', 'NA')->firstOrFail();
        $brazil = Region::where('code', 'BR')->firstOrFail();

        $teams = [
            [
                'name' => 'G2 Esports',
                'short_name' => 'G2',
                'region' => $europe,
                'country' => 'Germany',
            ],

            [
                'name' => 'Team Empire',
                'short_name' => 'Empire',
                'region' => $europe,
                'country' => 'Russia',
            ],

            [
                'name' => 'TSM',
                'short_name' => 'TSM',
                'region' => $northAmerica,
                'country' => 'United States',
            ],

            [
                'name' => 'Team Liquid',
                'short_name' => 'Liquid',
                'region' => $brazil,
                'country' => 'Netherlands',
            ],
        ];

        foreach ($teams as $data) {
            $country = Country::firstOrCreate(
                ['name' => $data['country']],
                [
                    'code' => $this->countryCode($data['country']),
                ]
            );

            Team::updateOrCreate(
                ['name' => $data['name']],
                [
                    'short_name' => $data['short_name'],
                    'country_id' => $country->id,
                ]
            );
        }
    }

    private function countryCode(string $country): string
    {
        return match ($country) {
            'Germany' => 'DE',
            'Russia' => 'RU',
            'United States' => 'US',
            'Netherlands' => 'NL',
            default => 'UNK',
        };
    }
}