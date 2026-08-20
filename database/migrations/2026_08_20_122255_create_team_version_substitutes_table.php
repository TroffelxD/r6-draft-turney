<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_version_substitutes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_version_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('player_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('overall_rating');

            $table->string('role')->nullable();

            /*
             * Beispiel:
             * clutch
             * momentum
             * tactical
             * map_specialist
             * mechanical
             */
            $table->string('buff_type')->nullable();

            $table->decimal('buff_strength', 5, 2)
                ->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique([
                'team_version_id',
                'player_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_version_substitutes');
    }
};