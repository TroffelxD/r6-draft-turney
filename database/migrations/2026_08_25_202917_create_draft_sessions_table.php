<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('draft_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            /*
             * easy
             * normal
             * hard
             * expert
             * legend
             */
            $table->string('difficulty')
                ->default('normal');

            /*
             * active
             * completed
             * abandoned
             */
            $table->string('status')
                ->default('active');

            $table->unsignedTinyInteger('current_round')
                ->default(1);

            $table->unsignedTinyInteger('rerolls_left')
                ->default(3);

            $table->unsignedTinyInteger('max_players')
                ->default(5);

            $table->boolean('include_t2')
                ->default(false);

            $table->unsignedSmallInteger('min_year')
                ->default(2017);

            $table->unsignedSmallInteger('max_year')
                ->default(2026);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draft_sessions');
    }
};