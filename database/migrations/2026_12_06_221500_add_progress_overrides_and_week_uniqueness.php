<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('progress_proyek')) {
            return;
        }

        $columns = Schema::getColumnListing('progress_proyek');

        Schema::table('progress_proyek', function (Blueprint $table) use ($columns): void {
            if (! in_array('planned_cumulative_override', $columns, true)) {
                $table->decimal('planned_cumulative_override', 5, 2)->nullable()->after('weekly_realization');
            }
            if (! in_array('actual_cumulative_override', $columns, true)) {
                $table->decimal('actual_cumulative_override', 5, 2)->nullable()->after('planned_cumulative_override');
            }
            if (! in_array('weekly_deviation_override', $columns, true)) {
                $table->decimal('weekly_deviation_override', 6, 2)->nullable()->after('actual_cumulative_override');
            }
            if (! in_array('cumulative_deviation_override', $columns, true)) {
                $table->decimal('cumulative_deviation_override', 6, 2)->nullable()->after('weekly_deviation_override');
            }
        });

        if (Schema::hasIndex('progress_proyek', 'progress_proyek_project_week_index')) {
            Schema::table('progress_proyek', function (Blueprint $table): void {
                $table->dropIndex('progress_proyek_project_week_index');
            });
        }
        if (! Schema::hasIndex('progress_proyek', 'progress_proyek_project_week_unique')) {
            $hasDuplicateWeeks = DB::table('progress_proyek')
                ->select('proyek_id', 'week_number')
                ->whereNotNull('week_number')
                ->groupBy('proyek_id', 'week_number')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            Schema::table('progress_proyek', function (Blueprint $table) use ($hasDuplicateWeeks): void {
                if ($hasDuplicateWeeks) {
                    $table->index(['proyek_id', 'week_number'], 'progress_proyek_project_week_index');

                    return;
                }

                $table->unique(['proyek_id', 'week_number'], 'progress_proyek_project_week_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('progress_proyek')) {
            return;
        }

        if (Schema::hasIndex('progress_proyek', 'progress_proyek_project_week_unique')) {
            Schema::table('progress_proyek', function (Blueprint $table): void {
                $table->dropUnique('progress_proyek_project_week_unique');
            });
        }
        if (Schema::hasColumn('progress_proyek', 'week_number') && ! Schema::hasIndex('progress_proyek', 'progress_proyek_project_week_index')) {
            Schema::table('progress_proyek', function (Blueprint $table): void {
                $table->index(['proyek_id', 'week_number'], 'progress_proyek_project_week_index');
            });
        }

        Schema::table('progress_proyek', function (Blueprint $table): void {
            foreach (['cumulative_deviation_override', 'weekly_deviation_override', 'actual_cumulative_override', 'planned_cumulative_override'] as $column) {
                if (Schema::hasColumn('progress_proyek', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
