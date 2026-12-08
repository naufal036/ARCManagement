<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('checklist_items') && ! Schema::hasColumn('checklist_items', 'status')) {
            Schema::table('checklist_items', function (Blueprint $table): void {
                $table->string('status', 30)->default('not_started')->after('is_completed');
                $table->index(['proyek_id', 'status'], 'checklist_items_project_status_index');
            });

            DB::table('checklist_items')
                ->where('is_completed', true)
                ->update(['status' => 'completed']);
        }

        if (Schema::hasTable('laporan_pengawasans')) {
            Schema::table('laporan_pengawasans', function (Blueprint $table): void {
                if (! Schema::hasColumn('laporan_pengawasans', 'nama_laporan')) {
                    $table->string('nama_laporan', 150)->nullable()->after('jenis_laporan');
                }

                if (! Schema::hasColumn('laporan_pengawasans', 'laporan_ke')) {
                    $table->string('laporan_ke', 50)->nullable()->after('nama_laporan');
                }
            });

            if (Schema::hasColumn('laporan_pengawasans', 'nama_laporan')
                && Schema::hasColumn('laporan_pengawasans', 'laporan_ke')
                && ! $this->hasIndex('laporan_pengawasans', 'laporan_pengawasan_project_type_number_unique')) {
                Schema::table('laporan_pengawasans', function (Blueprint $table): void {
                    $table->unique(
                        ['proyek_id', 'jenis_laporan', 'laporan_ke'],
                        'laporan_pengawasan_project_type_number_unique'
                    );
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('laporan_pengawasans')) {
            if ($this->hasIndex('laporan_pengawasans', 'laporan_pengawasan_project_type_number_unique')) {
                Schema::table('laporan_pengawasans', function (Blueprint $table): void {
                    $table->dropUnique('laporan_pengawasan_project_type_number_unique');
                });
            }

            $columns = array_values(array_filter(
                ['laporan_ke', 'nama_laporan'],
                fn (string $column): bool => Schema::hasColumn('laporan_pengawasans', $column),
            ));

            if ($columns !== []) {
                Schema::table('laporan_pengawasans', function (Blueprint $table) use ($columns): void {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('checklist_items') && Schema::hasColumn('checklist_items', 'status')) {
            Schema::table('checklist_items', function (Blueprint $table): void {
                $table->dropIndex('checklist_items_project_status_index');
                $table->dropColumn('status');
            });
        }
    }

    private function hasIndex(string $table, string $index): bool
    {
        return collect(Schema::getIndexes($table))->contains(
            fn (array $metadata): bool => $metadata['name'] === $index,
        );
    }
};
