<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('draft_picks', function (Blueprint $table) {
            if (!Schema::hasColumn('draft_picks', 'draft_id')) {
                $table
                    ->foreignId('draft_id')
                    ->nullable()
                    ->constrained('drafts')
                    ->cascadeOnDelete();
            }

            if (!Schema::hasColumn(
                'draft_picks',
                'event_team_player_id'
            )) {
                $table
                    ->foreignId('event_team_player_id')
                    ->nullable()
                    ->constrained('event_team_players')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn(
                'draft_picks',
                'event_team_coach_id'
            )) {
                $table
                    ->foreignId('event_team_coach_id')
                    ->nullable()
                    ->constrained('event_team_coaches')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn(
                'draft_picks',
                'draft_slot_id'
            )) {
                $table
                    ->foreignId('draft_slot_id')
                    ->nullable()
                    ->constrained('draft_slots')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn(
                'draft_picks',
                'pick_type'
            )) {
                $table
                    ->string('pick_type')
                    ->default('player');
            }

            if (!Schema::hasColumn(
                'draft_picks',
                'pick_number'
            )) {
                $table
                    ->unsignedInteger('pick_number')
                    ->default(1);
            }
        });
    }

    public function down(): void
    {
        Schema::table('draft_picks', function (Blueprint $table) {
            if (Schema::hasColumn(
                'draft_picks',
                'draft_id'
            )) {
                $table->dropForeign([
                    'draft_id'
                ]);

                $table->dropColumn(
                    'draft_id'
                );
            }

            if (Schema::hasColumn(
                'draft_picks',
                'event_team_player_id'
            )) {
                $table->dropForeign([
                    'event_team_player_id'
                ]);

                $table->dropColumn(
                    'event_team_player_id'
                );
            }

            if (Schema::hasColumn(
                'draft_picks',
                'event_team_coach_id'
            )) {
                $table->dropForeign([
                    'event_team_coach_id'
                ]);

                $table->dropColumn(
                    'event_team_coach_id'
                );
            }

            if (Schema::hasColumn(
                'draft_picks',
                'draft_slot_id'
            )) {
                $table->dropForeign([
                    'draft_slot_id'
                ]);

                $table->dropColumn(
                    'draft_slot_id'
                );
            }

            if (Schema::hasColumn(
                'draft_picks',
                'pick_type'
            )) {
                $table->dropColumn(
                    'pick_type'
                );
            }

            if (Schema::hasColumn(
                'draft_picks',
                'pick_number'
            )) {
                $table->dropColumn(
                    'pick_number'
                );
            }
        });
    }
};