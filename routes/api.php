<?php

use App\Http\Controllers\DraftController;
use Illuminate\Support\Facades\Route;

Route::prefix('draft')->group(function () {
    Route::post(
        '/start',
        [DraftController::class, 'start']
    );

    Route::get(
        '/{draftSession}',
        [DraftController::class, 'show']
    );

    Route::post(
        '/{draftSession}/pick',
        [DraftController::class, 'pick']
    );

    Route::post(
        '/{draftSession}/reroll',
        [DraftController::class, 'reroll']
    );
});