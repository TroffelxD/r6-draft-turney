<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_teams', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('region_id')
                ->nullable()
                ->constrained('regions')
                ->nullOnDelete();

            /*
             * Abschlussplatzierung.
             *
             * 1
             * 2
             * 3
             * 4
             * ...
             */
            $table->unsignedTinyInteger('placement')->nullable();

            $table->unsignedTinyInteger('group_placement')->nullable();

            $table->unsignedSmallInteger('matches_played')->default(0);
            $table->unsignedSmallInteger('matches_won')->default(0);
            $table->unsignedSmallInteger('matches_lost')->default(0);

            $table->unsignedSmallInteger('maps_played')->default(0);
            $table->unsignedSmallInteger('maps_won')->default(0);
            $table->unsignedSmallInteger('maps_lost')->default(0);

            $table->unsignedSmallInteger('rounds_won')->default(0);
            $table->unsignedSmallInteger('rounds_lost')->default(0);

            /*
             * Unser Simulator-Rating.
             *
             * Noch NICHT mit echten Werten befüllen.
             */
            $table->unsignedTinyInteger('overall_rating')->nullable();

            $table->unsignedTinyInteger('attack_rating')->nullable();
            $table->unsignedTinyInteger('defense_rating')->nullable();
            $table->unsignedTinyInteger('map_pool_rating')->nullable();
            $table->unsignedTinyInteger('consistency_rating')->nullable();

            /*
             * Datenqualität
             */
            $table->string('data_confidence')
                ->default('unknown');

            $table->boolean('roster_verified')
                ->default(false);

            $table->boolean('stats_verified')
                ->default(false);

            $table->text('source_url')->nullable();

            $table->timestamps();

            $table->unique([
                'event_id',
                'team_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_teams');
    }
};