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
        $columns = collect([
            'secure_browser_required',
            'secure_browser_allowed_keys',
            'secure_browser_download_url',
        ])->filter(fn (string $column): bool => Schema::hasColumn('exams', $column))->values()->all();

        if ($columns === []) {
            return;
        }

        Schema::table('exams', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->boolean('secure_browser_required')->default(false)->after('anti_cheat_violation_limit')->index();
            $table->json('secure_browser_allowed_keys')->nullable()->after('secure_browser_required');
            $table->string('secure_browser_download_url')->nullable()->after('secure_browser_allowed_keys');
        });
    }
};
