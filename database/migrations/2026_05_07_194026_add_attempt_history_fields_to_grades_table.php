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
        Schema::table('grades', function (Blueprint $table) {
            $table->unsignedInteger('attempt_number')->default(1)->after('student_id')->index();
            $table->foreignId('previous_grade_id')->nullable()->after('attempt_number')->constrained('grades')->nullOnDelete();
            $table->timestamp('archived_at')->nullable()->after('previous_grade_id')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('previous_grade_id');
            $table->dropColumn(['attempt_number', 'archived_at']);
        });
    }
};
