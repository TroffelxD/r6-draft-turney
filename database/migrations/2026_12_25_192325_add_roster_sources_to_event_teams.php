<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_team_players', function (Blueprint $table) {
            $table->string('draft_role')->nullable();
            $table->string('role_source')->nullable();
            $table->text('role_source_url')->nullable();
        });
        Schema::table('event_team_coaches', function (Blueprint $table) {
            $table->text('portrait_url')->nullable();
            $table->text('source_url')->nullable();
            $table->date('active_from')->nullable();
            $table->date('active_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('event_team_players', fn (Blueprint $table) => $table->dropColumn(['draft_role', 'role_source', 'role_source_url']));
        Schema::table('event_team_coaches', fn (Blueprint $table) => $table->dropColumn(['portrait_url', 'source_url', 'active_from', 'active_until']));
    }
};
