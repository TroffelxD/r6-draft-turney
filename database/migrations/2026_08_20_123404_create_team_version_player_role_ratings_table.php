<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_version_player_role_ratings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_version_player_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('role_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * 50 = sehr schlecht
             * 110 = historische Elite
             */
            $table->unsignedTinyInteger('rating');

            /*
             * Optional:
             * Wie gut passt der Spieler grundsätzlich zu dieser Rolle?
             */
            $table->unsignedTinyInteger('proficiency')
                ->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique([
                'team_version_player_id',
                'role_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_version_player_role_ratings');
    }
};