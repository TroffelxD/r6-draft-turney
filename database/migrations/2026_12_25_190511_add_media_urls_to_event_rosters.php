<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_teams', function (Blueprint $table) {
            $table->string('historical_name')->nullable();
            $table->text('logo_url')->nullable();
        });
        Schema::table('event_team_players', function (Blueprint $table) {
            $table->text('portrait_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_team_players', fn (Blueprint $table) => $table->dropColumn('portrait_url'));
        Schema::table('event_teams', fn (Blueprint $table) => $table->dropColumn(['logo_url', 'historical_name']));
    }
};
