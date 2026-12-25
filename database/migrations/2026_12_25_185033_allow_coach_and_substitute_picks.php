<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draft_picks', function (Blueprint $table) {
            $table->foreignId('event_team_player_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('draft_picks')->whereNull('event_team_player_id')->exists()) {
            throw new RuntimeException('Cannot require a player ID while coach picks exist.');
        }

        Schema::table('draft_picks', function (Blueprint $table) {
            $table->foreignId('event_team_player_id')->nullable(false)->change();
        });
    }
};
