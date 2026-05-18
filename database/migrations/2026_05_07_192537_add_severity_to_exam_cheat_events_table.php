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
        Schema::table('exam_cheat_events', function (Blueprint $table) {
            $table->enum('severity', ['low', 'medium', 'high'])->default('medium')->after('event_type')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exam_cheat_events', function (Blueprint $table) {
            $table->dropColumn('severity');
        });
    }
};
