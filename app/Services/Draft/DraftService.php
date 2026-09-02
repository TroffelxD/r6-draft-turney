<?php

namespace App\Services\Draft;

use App\Models\Draft;
use InvalidArgumentException;

class DraftService
{
    public function create(
        string $difficulty = 'normal'
    ): Draft {
        $config = config(
            "r6_draft.difficulties.{$difficulty}"
        );

        if (!$config) {
            throw new InvalidArgumentException(
                "Unknown difficulty: {$difficulty}"
            );
        }

        return Draft::create([
            'status' =>
                'active',

            'difficulty' =>
                $difficulty,

            'max_rerolls' =>
                $config['rerolls'],

            'rerolls_used' =>
                0,

            'current_round' =>
                1,

            'include_t2' =>
                $config['include_t2'],
        ]);
    }
}