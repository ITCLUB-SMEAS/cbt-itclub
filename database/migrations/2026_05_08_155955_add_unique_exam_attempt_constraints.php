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
        Schema::table('answers', function (Blueprint $table) {
            $table->unique(['grade_id', 'question_id'], 'answers_grade_id_question_id_unique');
            $table->index(['exam_id', 'exam_session_id', 'student_id'], 'answers_exam_session_student_index');
        });

        Schema::table('exam_groups', function (Blueprint $table) {
            $table->unique(['exam_id', 'exam_session_id', 'student_id'], 'exam_groups_exam_session_student_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('answers', function (Blueprint $table) {
            $table->dropUnique('answers_grade_id_question_id_unique');
            $table->dropIndex('answers_exam_session_student_index');
        });

        Schema::table('exam_groups', function (Blueprint $table) {
            $table->dropUnique('exam_groups_exam_session_student_unique');
        });
    }
};
