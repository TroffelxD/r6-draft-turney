<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_identities', function (Blueprint $table) {
            $table->id();

            /*
             * team
             * player
             * coach
             * event
             */
            $table->string('entity_type');

            $table->unsignedBigInteger('entity_id');

            /*
             * liquipedia
             * siegegg
             * ubisoft
             */
            $table->string('source');

            $table->string('external_id')->nullable();

            $table->string('external_name')->nullable();

            $table->text('external_url')->nullable();

            $table->timestamps();

            $table->index([
                'entity_type',
                'entity_id',
            ]);

            $table->unique([
                'source',
                'entity_type',
                'external_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_identities');
    }
};