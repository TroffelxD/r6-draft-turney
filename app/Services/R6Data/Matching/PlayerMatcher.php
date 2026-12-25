<?php

namespace App\Services\R6Data\Matching;

use App\Models\ExternalIdentity;
use App\Models\Player;
use Illuminate\Support\Str;

class PlayerMatcher
{
    public function findOrCreate(
        string $nickname,
        string $source,
        ?string $externalId = null
    ): Player {
        if ($externalId !== null) {
            $identity = ExternalIdentity::query()
                ->where('source', $source)
                ->where('entity_type', 'player')
                ->where('external_id', $externalId)
                ->first();

            if ($identity) {
                return Player::findOrFail($identity->entity_id);
            }
        }

        $player = Player::query()
            ->when($externalId !== null, fn ($query) => $query->whereNotIn(
                'id',
                ExternalIdentity::query()->select('entity_id')
                    ->where('source', $source)->where('entity_type', 'player')
            ))
            ->whereRaw(
                'LOWER(nickname) = ?',
                [Str::lower($nickname)]
            )
            ->first();

        if (!$player) {
            $player = Player::create([
                'nickname' => $nickname,
                'is_active' => true,
            ]);
        }

        if ($externalId !== null) {
            ExternalIdentity::updateOrCreate(
                [
                    'source' => $source,
                    'entity_type' => 'player',
                    'external_id' => $externalId,
                ],
                [
                    'entity_id' => $player->id,
                    'external_name' => $nickname,
                ]
            );
        }

        return $player;
    }
}