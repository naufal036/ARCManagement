<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('progress_proyek')) {
            return;
        }

        Schema::table('progress_proyek', function (Blueprint $table): void {
            if (! Schema::hasColumn('progress_proyek', 'week_number')) {
                $table->unsignedInteger('week_number')->nullable()->after('tanggal_laporan');
            }
            if (! Schema::hasColumn('progress_proyek', 'planned_percentage')) {
                $table->decimal('planned_percentage', 5, 2)->nullable()->after('week_number');
            }
            if (! Schema::hasColumn('progress_proyek', 'weekly_realization')) {
                $table->decimal('weekly_realization', 5, 2)->nullable()->after('planned_percentage');
            }

            if (! Schema::hasIndex('progress_proyek', 'progress_proyek_project_week_index')) {
                $table->index(['proyek_id', 'week_number'], 'progress_proyek_project_week_index');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('progress_proyek')) {
            return;
        }

        Schema::table('progress_proyek', function (Blueprint $table): void {
            if (Schema::hasIndex('progress_proyek', 'progress_proyek_project_week_index')) {
                $table->dropIndex('progress_proyek_project_week_index');
            }
            foreach (['weekly_realization', 'planned_percentage', 'week_number'] as $column) {
                if (Schema::hasColumn('progress_proyek', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
