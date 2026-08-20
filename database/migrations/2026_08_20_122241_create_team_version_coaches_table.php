<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_version_coaches', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_version_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('coach_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('overall_rating');

            $table->unsignedTinyInteger('strategy_rating')->nullable();
            $table->unsignedTinyInteger('attack_rating')->nullable();
            $table->unsignedTinyInteger('defense_rating')->nullable();
            $table->unsignedTinyInteger('adaptability_rating')->nullable();
            $table->unsignedTinyInteger('map_pool_rating')->nullable();

            $table->string('buff_type')->nullable();

            $table->decimal('buff_strength', 5, 2)
                ->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique([
                'team_version_id',
                'coach_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_version_coaches');
    }
};