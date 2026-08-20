<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_version_players', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_version_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('player_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * Draft-Rolle
             */
            $table->string('primary_role')->nullable();

            /*
             * Gesamtstärke dieses Spielers
             * innerhalb dieser historischen Team-Version.
             */
            $table->unsignedTinyInteger('overall_rating');

            /*
             * Individuelle Attribute
             */
            $table->unsignedTinyInteger('mechanics_rating')->nullable();
            $table->unsignedTinyInteger('game_sense_rating')->nullable();
            $table->unsignedTinyInteger('clutch_rating')->nullable();
            $table->unsignedTinyInteger('consistency_rating')->nullable();

            /*
             * Historische Performance
             */
            $table->decimal('rating_2_0', 5, 2)->nullable();
            $table->decimal('kpr', 5, 2)->nullable();
            $table->decimal('dpr', 5, 2)->nullable();

            $table->boolean('is_starter')
                ->default(true);

            $table->timestamps();

            $table->unique([
                'team_version_id',
                'player_id',
            ]);

            $table->index([
                'team_version_id',
                'overall_rating',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_version_players');
    }
};