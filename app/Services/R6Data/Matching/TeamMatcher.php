<?php

namespace App\Services\R6Data\Matching;

use App\Models\ExternalIdentity;
use App\Models\Team;
use Illuminate\Support\Str;

class TeamMatcher
{
    public function findOrCreate(
        string $name,
        string $source,
        ?string $externalId = null
    ): Team {
        if ($externalId !== null) {
            $identity = ExternalIdentity::query()
                ->where('source', $source)
                ->where('entity_type', 'team')
                ->where('external_id', $externalId)
                ->first();

            if ($identity) {
                return Team::findOrFail($identity->entity_id);
            }
        }

        $team = Team::query()
            ->when($externalId !== null, fn ($query) => $query->whereNotIn(
                'id',
                ExternalIdentity::query()->select('entity_id')
                    ->where('source', $source)->where('entity_type', 'team')
            ))
            ->whereRaw(
                'LOWER(name) = ?',
                [Str::lower($name)]
            )
            ->first();

        if (!$team) {
            $team = Team::create([
                'name' => $name,
                'short_name' => null,
                'country_id' => null,
            ]);
        }

        if ($externalId !== null) {
            ExternalIdentity::updateOrCreate(
                [
                    'source' => $source,
                    'entity_type' => 'team',
                    'external_id' => $externalId,
                ],
                [
                    'entity_id' => $team->id,
                    'external_name' => $name,
                ]
            );
        }

        return $team;
    }
}