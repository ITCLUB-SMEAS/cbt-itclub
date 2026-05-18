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
        Schema::table('exams', function (Blueprint $table) {
            $table->enum('anti_cheat_enabled', ['Y', 'N'])->default('Y')->after('show_answer');
            $table->unsignedInteger('anti_cheat_violation_limit')->default(3)->after('anti_cheat_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn([
                'anti_cheat_enabled',
                'anti_cheat_violation_limit',
            ]);
        });
    }
};
