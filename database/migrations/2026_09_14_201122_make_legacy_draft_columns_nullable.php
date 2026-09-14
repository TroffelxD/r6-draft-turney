<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('draft_picks', function (Blueprint $table) {
            $table->unsignedBigInteger('draft_session_id')->nullable()->change();
            $table->string('assigned_role')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('draft_picks')
            ->whereNull('draft_session_id')->orWhereNull('assigned_role')->exists()) {
            throw new RuntimeException('Cannot restore legacy requirements while new draft picks exist.');
        }

        Schema::table('draft_picks', function (Blueprint $table) {
            $table->unsignedBigInteger('draft_session_id')->nullable(false)->change();
            $table->string('assigned_role')->nullable(false)->change();
        });
    }
};
