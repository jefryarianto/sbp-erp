<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            $table->index(['project_id', 'report_date'], 'idx_daily_reports_project_date');
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->index(['reference_id', 'reference_type'], 'idx_journal_reference');
        });

        Schema::table('project_user', function (Blueprint $table) {
            $table->index('user_id', 'idx_project_user_user');
        });
    }

    public function down(): void
    {
        Schema::table('daily_reports', function (Blueprint $table) {
            $table->dropIndex('idx_daily_reports_project_date');
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex('idx_journal_reference');
        });

        Schema::table('project_user', function (Blueprint $table) {
            $table->dropIndex('idx_project_user_user');
        });
    }
};
