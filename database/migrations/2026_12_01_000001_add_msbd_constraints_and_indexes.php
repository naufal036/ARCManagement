<?php

// [MSBD - TAHAP 1] CHECK Constraint & Composite Index

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite does not support adding named CHECK constraints to an existing
        // table with ALTER TABLE. The application-level validation remains
        // active in the SQLite test database, while MySQL receives the
        // production constraints below.
        if (DB::getDriverName() !== 'sqlite') {
            // 1. CHECK Constraints (Integritas Domain di Level DBMS MySQL 8.4)
            DB::statement('
            ALTER TABLE proyek
            ADD CONSTRAINT chk_proyek_tanggal CHECK (tanggal_selesai IS NULL OR tanggal_selesai >= tanggal_mulai),
            ADD CONSTRAINT chk_proyek_anggaran CHECK (anggaran IS NULL OR anggaran >= 0),
            ADD CONSTRAINT chk_proyek_nilai_kontrak CHECK (nilai_kontrak IS NULL OR nilai_kontrak >= 0)
        ');

            DB::statement('
            ALTER TABLE contracts
            ADD CONSTRAINT chk_contracts_tanggal CHECK (end_date >= start_date),
            ADD CONSTRAINT chk_contracts_nilai CHECK (contract_value >= 0)
        ');

            DB::statement('
            ALTER TABLE contract_addendums
            ADD CONSTRAINT chk_addendums_nilai CHECK (additional_value >= 0)
        ');

            DB::statement('
            ALTER TABLE progress_proyek
            ADD CONSTRAINT chk_progress_persentase CHECK (persentase_progress >= 0 AND persentase_progress <= 100)
        ');

            DB::statement('
            ALTER TABLE laporan_pengawasans
            ADD CONSTRAINT chk_pengawasan_periode CHECK (periode_selesai >= periode_mulai),
            ADD CONSTRAINT chk_pengawasan_fisik CHECK (physical_progress IS NULL OR (physical_progress >= 0 AND physical_progress <= 100)),
            ADD CONSTRAINT chk_pengawasan_jadwal CHECK (schedule_progress IS NULL OR (schedule_progress >= 0 AND schedule_progress <= 100))
        ');
        }

        // 2. Composite Indexes (Optimasi Query Pencarian & Filter Laporan)
        Schema::table('proyek', function (Blueprint $table): void {
            $table->index(['status', 'tanggal_mulai'], 'idx_proyek_status_mulai');
        });

        Schema::table('contracts', function (Blueprint $table): void {
            $table->index(['project_id', 'status', 'end_date'], 'idx_contracts_project_status_end');
        });

        Schema::table('project_tasks', function (Blueprint $table): void {
            $table->index(['project_assignment_id', 'status', 'due_date'], 'idx_tasks_assignment_status_due');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role_id', 'status'], 'idx_users_role_status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('idx_users_role_status');
        });

        Schema::table('project_tasks', function (Blueprint $table): void {
            $table->dropIndex('idx_tasks_assignment_status_due');
        });

        Schema::table('contracts', function (Blueprint $table): void {
            $table->dropIndex('idx_contracts_project_status_end');
        });

        Schema::table('proyek', function (Blueprint $table): void {
            $table->dropIndex('idx_proyek_status_mulai');
        });

        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('
            ALTER TABLE laporan_pengawasans
            DROP CHECK chk_pengawasan_periode,
            DROP CHECK chk_pengawasan_fisik,
            DROP CHECK chk_pengawasan_jadwal
        ');

        DB::statement('
            ALTER TABLE progress_proyek
            DROP CHECK chk_progress_persentase
        ');

        DB::statement('
            ALTER TABLE contract_addendums
            DROP CHECK chk_addendums_nilai
        ');

        DB::statement('
            ALTER TABLE contracts
            DROP CHECK chk_contracts_tanggal,
            DROP CHECK chk_contracts_nilai
        ');

        DB::statement('
            ALTER TABLE proyek
            DROP CHECK chk_proyek_tanggal,
            DROP CHECK chk_proyek_anggaran,
            DROP CHECK chk_proyek_nilai_kontrak
        ');
    }
};
