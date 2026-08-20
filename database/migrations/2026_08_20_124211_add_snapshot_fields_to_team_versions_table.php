<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_versions', function (Blueprint $table) {
            $table->string('snapshot_type')
                ->default('season')
                ->after('season');

            $table->date('snapshot_date')
                ->nullable()
                ->after('snapshot_type');

            $table->string('display_name')
                ->nullable()
                ->after('name');

            $table->boolean('is_draftable')
                ->default(true)
                ->after('peak_rating');
        });
    }

    public function down(): void
    {
        Schema::table('team_versions', function (Blueprint $table) {
            $table->dropColumn([
                'snapshot_type',
                'snapshot_date',
                'display_name',
                'is_draftable',
            ]);
        });
    }
};