<?php

return [
    'difficulties' => [

        'easy' => [
            'rerolls' => 8,
            'include_t2' => false,
            'min_team_rating' => 85,
        ],

        'normal' => [
            'rerolls' => 5,
            'include_t2' => false,
            'min_team_rating' => 75,
        ],

        'hard' => [
            'rerolls' => 3,
            'include_t2' => true,
            'min_team_rating' => 65,
        ],

        'expert' => [
            'rerolls' => 1,
            'include_t2' => true,
            'min_team_rating' => null,
        ],

        'legend' => [
            'rerolls' => 0,
            'include_t2' => true,
            'min_team_rating' => null,
        ],
    ],
];