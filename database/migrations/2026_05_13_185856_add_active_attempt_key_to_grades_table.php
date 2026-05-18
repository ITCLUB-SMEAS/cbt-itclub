<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->string('active_attempt_key')->nullable()->after('archived_at');
        });

        DB::table('grades')
            ->whereNull('archived_at')
            ->orderBy('id')
            ->select(['id', 'exam_id', 'exam_session_id', 'student_id'])
            ->chunkById(100, function ($grades): void {
                foreach ($grades as $grade) {
                    DB::table('grades')
                        ->where('id', $grade->id)
                        ->update([
                            'active_attempt_key' => "{$grade->exam_id}:{$grade->exam_session_id}:{$grade->student_id}",
                        ]);
                }
            });

        Schema::table('grades', function (Blueprint $table) {
            $table->unique('active_attempt_key', 'grades_active_attempt_key_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropUnique('grades_active_attempt_key_unique');
            $table->dropColumn('active_attempt_key');
        });
    }
};
