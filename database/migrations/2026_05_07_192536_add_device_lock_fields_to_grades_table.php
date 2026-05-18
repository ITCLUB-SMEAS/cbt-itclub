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
            $table->string('locked_session_id')->nullable()->after('result_published_at')->index();
            $table->string('locked_ip_address', 45)->nullable()->after('locked_session_id');
            $table->text('locked_user_agent')->nullable()->after('locked_ip_address');
            $table->timestamp('locked_at')->nullable()->after('locked_user_agent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn([
                'locked_session_id',
                'locked_ip_address',
                'locked_user_agent',
                'locked_at',
            ]);
        });
    }
};
