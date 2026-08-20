<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('player_event_stats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_team_player_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * Sample Size
             */
            $table->unsignedSmallInteger('matches')->default(0);
            $table->unsignedSmallInteger('maps')->default(0);
            $table->unsignedInteger('rounds')->default(0);

            /*
             * Standard Stats
             */
            $table->unsignedInteger('kills')->nullable();
            $table->unsignedInteger('deaths')->nullable();
            $table->unsignedInteger('assists')->nullable();

            $table->decimal('kd', 7, 3)->nullable();
            $table->decimal('kpr', 7, 3)->nullable();
            $table->decimal('dpr', 7, 3)->nullable();

            /*
             * Siege-specific
             */
            $table->unsignedInteger('entry_kills')->nullable();
            $table->unsignedInteger('entry_deaths')->nullable();

            $table->decimal('entry_balance', 7, 3)->nullable();

            $table->unsignedInteger('plants')->nullable();
            $table->unsignedInteger('clutches')->nullable();

            $table->decimal('kost', 7, 3)->nullable();
            $table->decimal('survival_rate', 7, 3)->nullable();
            $table->decimal('headshot_percentage', 7, 3)->nullable();

            /*
             * Originales Rating der Quelle.
             *
             * NICHT unser 50-110 Rating.
             */
            $table->decimal('source_rating', 7, 3)->nullable();

            /*
             * Welche Rating-Formel?
             *
             * siegegg_1
             * siegegg_2
             * etc.
             */
            $table->string('rating_system')->nullable();

            /*
             * Import-Metadaten
             */
            $table->string('source_name')->nullable();
            $table->text('source_url')->nullable();

            $table->timestamps();

            $table->unique('event_team_player_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_event_stats');
    }
};