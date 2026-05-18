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
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->string('session_type', 20)->default('regular')->after('token')->index();
            $table->foreignId('source_exam_session_id')->nullable()->after('session_type')->constrained('exam_sessions')->nullOnDelete();
            $table->string('score_policy', 20)->default('latest')->after('source_exam_session_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('source_exam_session_id');
            $table->dropColumn(['session_type', 'score_policy']);
        });
    }
};
