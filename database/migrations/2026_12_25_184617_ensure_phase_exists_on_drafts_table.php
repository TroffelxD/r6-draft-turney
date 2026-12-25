<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('drafts', 'phase')) {
            Schema::table('drafts', function (Blueprint $table) {
                $table->string('phase')->default('players');
            });
        }
    }

    public function down(): void
    {
        // Preserve phase data, including columns created before this repair.
    }
};
