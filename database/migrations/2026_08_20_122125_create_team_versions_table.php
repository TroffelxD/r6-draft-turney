<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_versions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('team_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('region_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('name');

            $table->unsignedSmallInteger('year');

            /*
             * Optional genauer als nur das Jahr.
             *
             * Beispiele:
             * 2020
             * 2020_SI
             * 2020_STAGE_1
             * 2020_STAGE_2
             */
            $table->string('season')->nullable();

            $table->unsignedTinyInteger('overall_rating')
                ->nullable();

            $table->unsignedTinyInteger('international_rating')
                ->nullable();

            $table->unsignedTinyInteger('regional_rating')
                ->nullable();

            $table->unsignedTinyInteger('peak_rating')
                ->nullable();

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['year', 'region_id']);
            $table->index(['team_id', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_versions');
    }
};