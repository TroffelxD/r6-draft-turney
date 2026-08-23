<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('event_match_maps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_match_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('map_name');

            $table->foreignId('winner_team_id')
                ->nullable()
                ->constrained('teams')
                ->nullOnDelete();

            $table->unsignedTinyInteger('team_a_rounds')
                ->nullable();

            $table->unsignedTinyInteger('team_b_rounds')
                ->nullable();

            $table->unsignedTinyInteger('map_order')
                ->default(1);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_match_maps');
    }
};
