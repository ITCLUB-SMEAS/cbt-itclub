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
            $table->boolean('audio_monitoring_enabled')->default(false)->after('anti_cheat_violation_limit')->index();
            $table->decimal('audio_noise_threshold', 3, 2)->default(0.65)->after('audio_monitoring_enabled');
            $table->unsignedSmallInteger('audio_noise_duration_seconds')->default(3)->after('audio_noise_threshold');
            $table->unsignedSmallInteger('audio_noise_cooldown_seconds')->default(30)->after('audio_noise_duration_seconds');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn([
                'audio_monitoring_enabled',
                'audio_noise_threshold',
                'audio_noise_duration_seconds',
                'audio_noise_cooldown_seconds',
            ]);
        });
    }
};
