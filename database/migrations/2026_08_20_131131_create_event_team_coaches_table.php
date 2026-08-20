<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_team_coaches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('event_team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('coach_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * coach
             * assistant
             * analyst
             */
            $table->string('role')->default('coach');

            $table->unsignedTinyInteger('overall_rating')->nullable();

            $table->unsignedTinyInteger('strategy_rating')->nullable();
            $table->unsignedTinyInteger('adaptability_rating')->nullable();
            $table->unsignedTinyInteger('map_pool_rating')->nullable();

            $table->timestamps();

            $table->unique([
                'event_team_id',
                'coach_id',
                'role',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_team_coaches');
    }
};