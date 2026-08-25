<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draft_picks', function (Blueprint $table) {
            $table->id();

            $table->foreignId('draft_session_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('event_team_player_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * entry
             * flex
             * support
             * igl
             */
            $table->string('assigned_role');

            $table->unsignedTinyInteger('pick_number');

            /*
             * Rating zum Zeitpunkt des Drafts.
             * Damit spätere Rating-Änderungen alte Drafts
             * nicht verändern.
             */
            $table->unsignedTinyInteger('rating_snapshot')
                ->nullable();

            $table->timestamps();

            $table->unique([
                'draft_session_id',
                'pick_number',
            ]);

            $table->unique([
                'draft_session_id',
                'event_team_player_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draft_picks');
    }
};