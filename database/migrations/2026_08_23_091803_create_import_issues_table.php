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
        Schema::create('import_issues', function (Blueprint $table) {
            $table->id();
        
            $table->string('type');
        
            /*
             * unknown_team
             * ambiguous_player
             * missing_roster
             * missing_stats
             * duplicate_event
             */
            $table->string('code');
        
            $table->string('source');
        
            $table->text('value')->nullable();
        
            $table->json('context')->nullable();
        
            $table->boolean('resolved')->default(false);
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_issues');
    }
};
