<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drafts', function (Blueprint $table) {
            $table
                ->string('status')
                ->default('active');

            $table
                ->string('difficulty')
                ->default('normal');

            $table
                ->unsignedInteger('max_rerolls')
                ->default(5);

            $table
                ->unsignedInteger('rerolls_used')
                ->default(0);

            $table
                ->unsignedInteger('current_round')
                ->default(1);

            $table
                ->boolean('include_t2')
                ->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('drafts', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'difficulty',
                'max_rerolls',
                'rerolls_used',
                'current_round',
                'include_t2',
            ]);
        });
    }
};