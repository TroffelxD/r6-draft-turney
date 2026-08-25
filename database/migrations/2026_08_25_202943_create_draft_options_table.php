<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draft_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('draft_session_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('event_team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('round');

            $table->boolean('is_active')
                ->default(true);

            $table->boolean('was_rerolled')
                ->default(false);

            $table->timestamps();

            $table->index([
                'draft_session_id',
                'round',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draft_options');
    }
};