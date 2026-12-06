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
        if (! Schema::hasTable('progress_proyek')) {
            return;
        }

        $columns = Schema::getColumnListing('progress_proyek');
        Schema::table('progress_proyek', function (Blueprint $table) use ($columns): void {
            if (! in_array('status_validasi', $columns, true)) {
                $table->string('status_validasi', 30)->default('draft')->after('rencana_selanjutnya');
            }
            if (! in_array('submitted_at', $columns, true)) {
                $table->timestamp('submitted_at')->nullable()->after('status_validasi');
            }
            if (! in_array('validated_at', $columns, true)) {
                $table->timestamp('validated_at')->nullable()->after('submitted_at');
            }
            if (! in_array('validated_by', $columns, true)) {
                $table->foreignId('validated_by')->nullable()->after('validated_at')->constrained('users')->nullOnDelete();
            }
            $table->index(['proyek_id', 'status_validasi', 'tanggal_laporan'], 'progress_proyek_workflow_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('progress_proyek')) {
            return;
        }

        $columns = Schema::getColumnListing('progress_proyek');
        Schema::table('progress_proyek', function (Blueprint $table) use ($columns): void {
            if (in_array('validated_by', $columns, true)) {
                $table->dropForeign(['validated_by']);
            }
            $table->dropIndex('progress_proyek_workflow_index');
            $dropColumns = array_values(array_intersect($columns, ['status_validasi', 'submitted_at', 'validated_at', 'validated_by']));
            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
