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
            $table->decimal('passing_grade', 5, 2)->default(0)->after('duration');
            $table->unsignedInteger('max_attempts')->default(1)->after('passing_grade');
            $table->unsignedInteger('late_entry_limit_minutes')->nullable()->after('max_attempts');
            $table->enum('result_visibility', ['hidden', 'score_only', 'score_and_review'])->default('score_and_review')->after('show_answer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn([
                'passing_grade',
                'max_attempts',
                'late_entry_limit_minutes',
                'result_visibility',
            ]);
        });
    }
};
