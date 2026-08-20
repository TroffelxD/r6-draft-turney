<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_version_player_game_roles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_version_player_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('role_id')
                ->constrained()
                ->cascadeOnDelete();

            /*
             * Primary / Secondary / Tertiary
             */
            $table->unsignedTinyInteger('priority')
                ->default(1);

            $table->timestamps();

            $table->unique([
                'team_version_player_id',
                'role_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_version_player_game_roles');
    }
};