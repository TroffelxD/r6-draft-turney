<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_team_player_roles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_team_player_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('role_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * 50 - 110
             */
            $table->unsignedTinyInteger('rating')
                ->nullable();

            /*
             * Historische Rolle
             */
            $table->boolean('is_primary')
                ->default(false);

            $table->boolean('is_secondary')
                ->default(false);

            /*
             * Darf der Spieler im Draft
             * diese Rolle besetzen?
             */
            $table->boolean('is_eligible')
                ->default(false);

            /*
             * verified
             * high
             * medium
             * low
             * unknown
             */
            $table->string('confidence')
                ->default('unknown');

            $table->string('source')
                ->nullable();

            $table->text('source_url')
                ->nullable();

            $table->timestamps();

            $table->unique([
                'event_team_player_id',
                'role_id',
            ]);

            $table->index([
                'role_id',
                'is_eligible',
                'rating',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'event_team_player_roles'
        );
    }
};