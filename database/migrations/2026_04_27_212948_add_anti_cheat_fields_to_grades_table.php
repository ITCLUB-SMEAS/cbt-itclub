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
            $table->unsignedInteger('anti_cheat_violation_count')->default(0)->after('grade');
            $table->enum('ended_reason', ['submitted', 'time_expired', 'anti_cheat'])->nullable()->after('anti_cheat_violation_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn([
                'anti_cheat_violation_count',
                'ended_reason',
            ]);
        });
    }
};
