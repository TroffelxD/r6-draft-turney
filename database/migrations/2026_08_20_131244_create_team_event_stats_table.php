<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_event_stats', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedSmallInteger('matches')->default(0);

            $table->unsignedSmallInteger('matches_won')->default(0);
            $table->unsignedSmallInteger('matches_lost')->default(0);

            $table->unsignedSmallInteger('maps_won')->default(0);
            $table->unsignedSmallInteger('maps_lost')->default(0);

            $table->unsignedInteger('rounds_won')->default(0);
            $table->unsignedInteger('rounds_lost')->default(0);

            $table->decimal('match_win_percentage', 7, 3)->nullable();
            $table->decimal('map_win_percentage', 7, 3)->nullable();
            $table->decimal('round_win_percentage', 7, 3)->nullable();

            $table->string('source_name')->nullable();
            $table->text('source_url')->nullable();

            $table->timestamps();

            $table->unique('event_team_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_event_stats');
    }
};