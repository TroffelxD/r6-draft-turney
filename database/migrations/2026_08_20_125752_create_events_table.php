<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('slug')->unique();

            $table->unsignedSmallInteger('year');

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            /*
             * S, A, B, ...
             */
            $table->string('tier', 10)->nullable();

            /*
             * invitational
             * major
             * regional_stage
             * regional_final
             * pro_league_final
             * ewc
             * gamers8
             * qualifier
             * other
             */
            $table->string('type');

            $table->foreignId('region_id')
                ->nullable()
                ->constrained('regions')
                ->nullOnDelete();

            $table->boolean('is_international')->default(false);

            /*
             * Darf das Event Teams für den Draft liefern?
             */
            $table->boolean('draft_eligible')->default(true);

            /*
             * T1 / T2 / T3
             */
            $table->unsignedTinyInteger('competitive_level')
                ->default(1);

            /*
             * Später für Rating-Berechnung.
             */
            $table->decimal('rating_weight', 5, 2)
                ->default(1.00);

            /*
             * Import / Nachvollziehbarkeit
             */
            $table->string('source_name')->nullable();
            $table->text('source_url')->nullable();

            $table->timestamps();

            $table->index(['year', 'type']);
            $table->index(['year', 'competitive_level']);
            $table->index('draft_eligible');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};