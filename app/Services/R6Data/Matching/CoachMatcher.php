<?php

namespace App\Services\R6Data\Matching;

use App\Models\Coach;
use App\Models\ExternalIdentity;
use Illuminate\Support\Str;

class CoachMatcher
{
    public function findOrCreate(
        string $nickname,
        string $source,
        ?string $externalId = null
    ): Coach {
        if ($externalId !== null) {
            $identity = ExternalIdentity::query()
                ->where('source', $source)
                ->where('entity_type', 'coach')
                ->where('external_id', $externalId)
                ->first();

            if ($identity !== null) {
                return Coach::findOrFail(
                    $identity->entity_id
                );
            }
        }

        $coach = Coach::query()
            ->whereRaw(
                'LOWER(nickname) = ?',
                [Str::lower($nickname)]
            )
            ->first();

        if ($coach === null) {
            $coach = Coach::create([
                'nickname' => $nickname,
                'real_name' => null,
                'country_id' => null,
            ]);
        }

        if ($externalId !== null) {
            ExternalIdentity::updateOrCreate(
                [
                    'source' => $source,
                    'entity_type' => 'coach',
                    'external_id' => $externalId,
                ],
                [
                    'entity_id' => $coach->id,
                    'external_name' => $nickname,
                ]
            );
        }

        return $coach;
    }
}