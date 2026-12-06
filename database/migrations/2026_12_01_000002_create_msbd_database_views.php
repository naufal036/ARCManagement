<?php

// [MSBD - TAHAP 2] Database VIEW (Ringkasan Proyek, Kontrak, Arsip, Kinerja Tim)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Method up() dijalankan saat perintah `php artisan migrate` dieksekusi.
     * Bagian ini membuat 4 Database VIEW di MySQL untuk menyederhanakan
     * query laporan multi-tabel (JOIN & agregasi) pada aplikasi ARC Management.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $roleNameColumn = Schema::hasColumn('roles', 'nama_role') ? 'r.nama_role' : 'r.name';

        // =====================================================================
        // VIEW 1: vw_ringkasan_proyek
        // Fungsi: Menggabungkan profil proyek, nama klien, jenis pekerjaan,
        //         persentase progres terbaru, total kontrak, jumlah dokumen,
        //         dan jumlah anggota tim aktif dalam satu tabel virtual.
        // =====================================================================
        DB::statement("
            CREATE OR REPLACE VIEW vw_ringkasan_proyek AS
            SELECT
                p.id AS proyek_id,
                p.kode_proyek,
                p.nama_proyek,
                p.project_type,
                p.status AS status_proyek,
                p.tanggal_mulai,
                p.tanggal_selesai,
                p.lokasi,
                p.anggaran,
                k.nama_klien,
                k.jenis_client,
                jp.nama_pekerjaan,
                COALESCE(pp.progress_terakhir, 0.00) AS progress_terakhir,
                pp.tanggal_progress_terakhir,
                COALESCE(pp.jumlah_laporan_progress, 0) AS jumlah_laporan_progress,
                COALESCE(c.jumlah_kontrak, 0) AS jumlah_kontrak,
                COALESCE(c.total_nilai_kontrak_awal, 0.00) AS total_nilai_kontrak_awal,
                COALESCE(dp.jumlah_dokumen, 0) AS jumlah_dokumen,
                COALESCE(dp.dokumen_disetujui, 0) AS dokumen_disetujui,
                COALESCE(pa.jumlah_anggota_tim, 0) AS jumlah_anggota_tim
            FROM proyek p
            INNER JOIN klien k ON p.klien_id = k.id
            INNER JOIN jenis_pekerjaan jp ON p.jenis_pekerjaan_id = jp.id
            LEFT JOIN (
                SELECT
                    proyek_id,
                    MAX(persentase_progress) AS progress_terakhir,
                    MAX(tanggal_laporan) AS tanggal_progress_terakhir,
                    COUNT(*) AS jumlah_laporan_progress
                FROM progress_proyek
                GROUP BY proyek_id
            ) pp ON pp.proyek_id = p.id
            LEFT JOIN (
                SELECT
                    project_id,
                    COUNT(*) AS jumlah_kontrak,
                    COALESCE(SUM(contract_value), 0) AS total_nilai_kontrak_awal
                FROM contracts
                GROUP BY project_id
            ) c ON c.project_id = p.id
            LEFT JOIN (
                SELECT
                    proyek_id,
                    COUNT(*) AS jumlah_dokumen,
                    SUM(CASE WHEN status_verifikasi = 'approved' THEN 1 ELSE 0 END) AS dokumen_disetujui
                FROM dokumen_proyek
                GROUP BY proyek_id
            ) dp ON dp.proyek_id = p.id
            LEFT JOIN (
                SELECT
                    project_id,
                    COUNT(*) AS jumlah_anggota_tim
                FROM project_assignments
                WHERE status = 'active'
                GROUP BY project_id
            ) pa ON pa.project_id = p.id
        ");

        // =====================================================================
        // VIEW 2: vw_rekap_kontrak_addendum
        // Fungsi: Menghitung nilai kontrak awal, total tambahan nilai dari
        //         seluruh addendum, nilai kontrak akhir setelah addendum,
        //         serta tanggal berakhir kontrak terbaru secara otomatis.
        // =====================================================================
        DB::statement('
            CREATE OR REPLACE VIEW vw_rekap_kontrak_addendum AS
            SELECT
                c.id AS contract_id,
                c.contract_number,
                c.contract_name,
                c.contract_date,
                c.start_date,
                c.end_date,
                c.status AS status_kontrak,
                p.id AS proyek_id,
                p.kode_proyek,
                p.nama_proyek,
                k.nama_klien,
                c.contract_value AS nilai_kontrak_awal,
                COALESCE(ca.jumlah_addendum, 0) AS jumlah_addendum,
                COALESCE(ca.total_nilai_tambahan, 0.00) AS total_nilai_tambahan,
                (c.contract_value + COALESCE(ca.total_nilai_tambahan, 0.00)) AS nilai_kontrak_akhir,
                COALESCE(ca.tanggal_selesai_terbaru, c.end_date) AS tanggal_selesai_efektif
            FROM contracts c
            INNER JOIN proyek p ON c.project_id = p.id
            INNER JOIN klien k ON p.klien_id = k.id
            LEFT JOIN (
                SELECT
                    contract_id,
                    COUNT(*) AS jumlah_addendum,
                    COALESCE(SUM(additional_value), 0) AS total_nilai_tambahan,
                    MAX(new_end_date) AS tanggal_selesai_terbaru
                FROM contract_addendums
                GROUP BY contract_id
            ) ca ON ca.contract_id = c.id
        ');

        // =====================================================================
        // VIEW 3: vw_arsip_dokumen_lengkap
        // Fungsi: Menampilkan daftar dokumen proyek beserta kategori, jumlah
        //         total revisi/versi, nama file versi terbaru, ekstensi,
        //         ukuran file, dan nama staf yang terakhir mengunggahnya.
        // =====================================================================
        DB::statement('
            CREATE OR REPLACE VIEW vw_arsip_dokumen_lengkap AS
            SELECT
                dp.id AS dokumen_id,
                dp.nomor_dokumen,
                dp.nama_dokumen,
                dp.status_verifikasi,
                dp.verification_cycle,
                dp.created_at AS tanggal_dibuat,
                dp.updated_at AS terakhir_diperbarui,
                p.id AS proyek_id,
                p.kode_proyek,
                p.nama_proyek,
                kd.kode_kategori,
                kd.nama_kategori,
                COALESCE(v_stat.total_versi, 0) AS total_versi,
                vd.nomor_versi AS versi_terbaru,
                vd.nama_file_asli AS file_terbaru,
                vd.ekstensi,
                vd.ukuran_file,
                u.name AS pengunggah_terakhir
            FROM dokumen_proyek dp
            INNER JOIN proyek p ON dp.proyek_id = p.id
            LEFT JOIN kategori_dokumen kd ON dp.kategori_dokumen_id = kd.id
            LEFT JOIN (
                SELECT
                    dokumen_proyek_id,
                    COUNT(*) AS total_versi,
                    MAX(nomor_versi) AS max_versi
                FROM versi_dokumen
                GROUP BY dokumen_proyek_id
            ) v_stat ON v_stat.dokumen_proyek_id = dp.id
            LEFT JOIN versi_dokumen vd
                ON vd.dokumen_proyek_id = dp.id
                AND vd.nomor_versi = v_stat.max_versi
            LEFT JOIN users u ON vd.user_id = u.id
        ');

        // =====================================================================
        // VIEW 4: vw_kinerja_tugas_tim
        // Fungsi: Memantau beban kerja dan capaian tugas per anggota tim di
        //         setiap proyek (total tugas, selesai, berjalan, dan terlambat).
        // =====================================================================
        DB::statement("
            CREATE OR REPLACE VIEW vw_kinerja_tugas_tim AS
            SELECT
                pa.id AS assignment_id,
                pa.role_in_project,
                pa.assigned_date,
                pa.status AS status_penugasan,
                p.id AS proyek_id,
                p.kode_proyek,
                p.nama_proyek,
                u.id AS user_id,
                u.name AS nama_anggota,
                u.jabatan,
                {$roleNameColumn} AS nama_role,
                COALESCE(t.total_tugas, 0) AS total_tugas,
                COALESCE(t.tugas_selesai, 0) AS tugas_selesai,
                COALESCE(t.tugas_berjalan, 0) AS tugas_berjalan,
                COALESCE(t.tugas_terlambat, 0) AS tugas_terlambat
            FROM project_assignments pa
            INNER JOIN proyek p ON pa.project_id = p.id
            INNER JOIN users u ON pa.user_id = u.id
            LEFT JOIN roles r ON u.role_id = r.id
            LEFT JOIN (
                SELECT
                    project_assignment_id,
                    COUNT(*) AS total_tugas,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS tugas_selesai,
                    SUM(CASE WHEN status NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END) AS tugas_berjalan,
                    SUM(CASE WHEN status NOT IN ('completed', 'cancelled') AND due_date < CURDATE() THEN 1 ELSE 0 END) AS tugas_terlambat
                FROM project_tasks
                GROUP BY project_assignment_id
            ) t ON t.project_assignment_id = pa.id
        ");
    }

    /**
     * Method down() dijalankan jika migrasi di-rollback (`php artisan migrate:rollback`).
     * Bagian ini menghapus keempat VIEW di atas agar database kembali bersih.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS vw_kinerja_tugas_tim');
        DB::statement('DROP VIEW IF EXISTS vw_arsip_dokumen_lengkap');
        DB::statement('DROP VIEW IF EXISTS vw_rekap_kontrak_addendum');
        DB::statement('DROP VIEW IF EXISTS vw_ringkasan_proyek');
    }
};
