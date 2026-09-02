<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('draft_offers', function (Blueprint $table) {
            $table->id();
        
            $table->foreignId('draft_id')
                ->constrained()
                ->cascadeOnDelete();
        
            $table->foreignId('event_team_id')
                ->constrained()
                ->cascadeOnDelete();
        
            $table->unsignedTinyInteger('round');
        
            $table->boolean('used')
                ->default(false);
        
            $table->boolean('rerolled')
                ->default(false);
        
            $table->timestamps();
        
            $table->index([
                'draft_id',
                'round',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('draft_offers');
    }
};
