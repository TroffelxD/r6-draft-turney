<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_team_players', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('player_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * starter
             * substitute
             * standin
             */
            $table->string('status')
                ->default('starter');

            /*
             * entry
             * flex
             * support
             * igl
             */
            $table->string('primary_role')->nullable();

            $table->boolean('is_igl')->default(false);

            /*
             * Manche Spieler wechseln während
             * eines Events / Matches Rollen.
             */
            $table->string('secondary_role')->nullable();

            /*
             * Unser später berechnetes 50-110 Rating.
             */
            $table->unsignedTinyInteger('overall_rating')->nullable();

            $table->unsignedTinyInteger('entry_rating')->nullable();
            $table->unsignedTinyInteger('flex_rating')->nullable();
            $table->unsignedTinyInteger('support_rating')->nullable();
            $table->unsignedTinyInteger('igl_rating')->nullable();

            $table->boolean('stats_available')
                ->default(false);

            $table->timestamps();

            $table->unique([
                'event_team_id',
                'player_id',
            ]);

            $table->index([
                'primary_role',
                'overall_rating',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_team_players');
    }
};