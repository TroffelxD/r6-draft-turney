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
        Schema::create('draft_slots', function (Blueprint $table) {
            $table->id();
        
            $table->string('name');
            $table->string('slug')->unique();
        
            $table->foreignId('required_role_id')
                ->nullable()
                ->constrained('roles')
                ->nullOnDelete();
        
            $table->unsignedTinyInteger('sort_order');
        
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('draft_slots');
    }
};
