<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('regions')
                ->nullOnDelete();

            $table->string('name');
            $table->string('code')->unique();

            /*
             * geographic
             * historical
             * current
             * subregion
             */
            $table->string('type')->default('historical');

            $table->unsignedSmallInteger('valid_from')
                ->nullable();

            $table->unsignedSmallInteger('valid_until')
                ->nullable();

            $table->boolean('is_current')
                ->default(false);

            $table->timestamps();

            $table->index(['valid_from', 'valid_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};