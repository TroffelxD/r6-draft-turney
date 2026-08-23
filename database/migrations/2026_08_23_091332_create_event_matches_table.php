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
        Schema::create('event_matches', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('event_id')
                ->constrained()
                ->cascadeOnDelete();
            
            $table->foreignId('team_a_id')
                ->constrained('teams')
                ->cascadeOnDelete();
            
            $table->foreignId('team_b_id')
                ->constrained('teams')
                ->cascadeOnDelete();
            
            $table->unsignedTinyInteger('team_a_score')
                ->nullable();
            
            $table->unsignedTinyInteger('team_b_score')
                ->nullable();
            
            $table->string('format')->nullable();
            
            /*
             * group
             * swiss
             * upper
             * lower
             * quarterfinal
             * semifinal
             * final
             */
            $table->string('stage')->nullable();
            
            $table->dateTime('played_at')->nullable();
            
            $table->text('source_url')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_matches');
    }
};
