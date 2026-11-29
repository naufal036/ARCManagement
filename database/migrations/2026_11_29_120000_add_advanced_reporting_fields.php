<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('weekly_documentation_photos')) {
            $columns = Schema::getColumnListing('weekly_documentation_photos');

            Schema::table('weekly_documentation_photos', function (Blueprint $table) use ($columns): void {
                if (! in_array('uploaded_by', $columns, true)) {
                    $table->foreignId('uploaded_by')->nullable()->after('weekly_documentation_id')->constrained('users')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('laporan_pengawasans')) {
            $columns = Schema::getColumnListing('laporan_pengawasans');

            Schema::table('laporan_pengawasans', function (Blueprint $table) use ($columns): void {
                if (! in_array('physical_progress', $columns, true)) {
                    $table->decimal('physical_progress', 5, 2)->nullable()->after('jenis_laporan');
                }
                if (! in_array('schedule_progress', $columns, true)) {
                    $table->decimal('schedule_progress', 5, 2)->nullable()->after('physical_progress');
                }
                if (! in_array('issues', $columns, true)) {
                    $table->text('issues')->nullable()->after('kegiatan_selesai');
                }
                if (! in_array('recommendations', $columns, true)) {
                    $table->text('recommendations')->nullable()->after('issues');
                }
                if (! in_array('materials_equipment', $columns, true)) {
                    $table->text('materials_equipment')->nullable()->after('recommendations');
                }
                if (! in_array('safety_checklist', $columns, true)) {
                    $table->json('safety_checklist')->nullable()->after('inspection_checklist');
                }
                if (! in_array('quality_checklist', $columns, true)) {
                    $table->json('quality_checklist')->nullable()->after('safety_checklist');
                }
                if (! in_array('cleanliness_checklist', $columns, true)) {
                    $table->json('cleanliness_checklist')->nullable()->after('quality_checklist');
                }
                if (! in_array('submitted_at', $columns, true)) {
                    $table->timestamp('submitted_at')->nullable()->after('status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('weekly_documentation_photos')) {
            $columns = array_intersect(Schema::getColumnListing('weekly_documentation_photos'), ['uploaded_by']);
            if ($columns !== []) {
                Schema::table('weekly_documentation_photos', fn (Blueprint $table) => $table->dropConstrainedForeignId('uploaded_by'));
            }
        }

        if (Schema::hasTable('laporan_pengawasans')) {
            $columns = array_intersect(Schema::getColumnListing('laporan_pengawasans'), [
                'physical_progress', 'schedule_progress', 'issues', 'recommendations', 'materials_equipment',
                'safety_checklist', 'quality_checklist', 'cleanliness_checklist', 'submitted_at',
            ]);
            if ($columns !== []) {
                Schema::table('laporan_pengawasans', fn (Blueprint $table) => $table->dropColumn($columns));
            }
        }
    }
};
