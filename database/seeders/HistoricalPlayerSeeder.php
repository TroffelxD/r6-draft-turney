<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Player;
use Illuminate\Database\Seeder;

class HistoricalPlayerSeeder extends Seeder
{
    public function run(): void
    {
        $players = [
            ['nickname' => 'Beaulo', 'country' => 'United States'],
            ['nickname' => 'Achieved', 'country' => 'United States'],
            ['nickname' => 'Merc', 'country' => 'United States'],
            ['nickname' => 'Geoometrics', 'country' => 'United States'],
            ['nickname' => 'Chala', 'country' => 'United States'],

            ['nickname' => 'Pengu', 'country' => 'Denmark'],
            ['nickname' => 'Kantoraketti', 'country' => 'Finland'],
            ['nickname' => 'UUNO', 'country' => 'Finland'],
            ['nickname' => 'CTZN', 'country' => 'United Kingdom'],
            ['nickname' => 'Virtue', 'country' => 'Australia'],

            ['nickname' => 'ShepparD', 'country' => 'Russia'],
            ['nickname' => 'JoyStiCK', 'country' => 'Russia'],
            ['nickname' => 'karzheka', 'country' => 'Estonia'],
            ['nickname' => 'Scyther', 'country' => 'Russia'],
            ['nickname' => 'Dan', 'country' => 'Russia'],
        ];

        foreach ($players as $data) {
            $country = Country::firstOrCreate(
                ['name' => $data['country']],
                [
                    'code' => $this->countryCode($data['country']),
                ]
            );

            Player::updateOrCreate(
                ['nickname' => $data['nickname']],
                [
                    'country_id' => $country->id,
                    'is_active' => true,
                ]
            );
        }
    }

    private function countryCode(string $country): string
    {
        return match ($country) {
            'United States' => 'US',
            'Denmark' => 'DK',
            'Finland' => 'FI',
            'United Kingdom' => 'GB',
            'Australia' => 'AU',
            'Russia' => 'RU',
            'Estonia' => 'EE',
            default => 'UNK',
        };
    }
}