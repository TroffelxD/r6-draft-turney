<?php

use App\Http\Controllers\Api\DraftController;
use App\Http\Controllers\Api\TournamentController;
use Illuminate\Support\Facades\Route;

Route::get('/drafts/{draft}/tournament', TournamentController::class);

Route::prefix('drafts')->group(function () {
    Route::post(
        '/',
        [DraftController::class, 'store']
    );

    Route::get(
        '/{draft}',
        [DraftController::class, 'show']
    );

    Route::get(
        '/{draft}/offer',
        [DraftController::class, 'offer']
    );

    Route::get(
        '/{draft}/slots',
        [DraftController::class, 'slots']
    );

    Route::post(
        '/{draft}/pick',
        [DraftController::class, 'pick']
    );

    Route::post(
        '/{draft}/reroll',
        [DraftController::class, 'reroll']
    );

    Route::get(
        '/{draft}/coach-offer',
        [
            DraftController::class,
            'coachOffer',
        ]
    );
    
    Route::post(
        '/{draft}/coach-pick',
        [
            DraftController::class,
            'coachPick',
        ]
    );
    
    Route::get(
        '/{draft}/substitute-offer',
        [
            DraftController::class,
            'substituteOffer',
        ]
    );

    Route::post(
        '/{draft}/substitute-pick',
        [
            DraftController::class,
            'substitutePick',
        ]
    );
});