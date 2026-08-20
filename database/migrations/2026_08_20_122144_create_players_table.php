<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();

            $table->string('nickname');
            $table->string('real_name')->nullable();

            $table->foreignId('country_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->date('birth_date')->nullable();

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();

            $table->index('nickname');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};