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
        Schema::table('draft_rerolls', function (Blueprint $table) {
            $table->foreignId('draft_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('event_team_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('round')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('draft_rerolls', function (Blueprint $table) {
            $table->dropConstrainedForeignId('draft_id');
            $table->dropConstrainedForeignId('event_team_id');
            $table->dropColumn('round');
        });
    }
};
