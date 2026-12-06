<?php

// [MSBD - TAHAP 4] Stored Function & Stored Procedure (Kalkulasi Kontrak, Indikator Jadwal, Rekap Proyek & Penugasan Tim)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        // =====================================================================
        // STORED FUNCTIONS (3 Fungsi)
        // =====================================================================

        DB::unprepared('DROP FUNCTION IF EXISTS fn_hitung_nilai_kontrak_akhir');
        DB::unprepared('
            CREATE FUNCTION fn_hitung_nilai_kontrak_akhir(p_contract_id BIGINT UNSIGNED)
            RETURNS DECIMAL(15,2)
            READS SQL DATA
            BEGIN
                DECLARE v_awal DECIMAL(15,2) DEFAULT 0.00;
                DECLARE v_tambahan DECIMAL(15,2) DEFAULT 0.00;

                SELECT COALESCE(contract_value, 0.00) INTO v_awal
                FROM contracts
                WHERE id = p_contract_id
                LIMIT 1;

                SELECT COALESCE(SUM(additional_value), 0.00) INTO v_tambahan
                FROM contract_addendums
                WHERE contract_id = p_contract_id;

                RETURN v_awal + v_tambahan;
            END
        ');

        DB::unprepared('DROP FUNCTION IF EXISTS fn_persentase_progress_proyek');
        DB::unprepared('
            CREATE FUNCTION fn_persentase_progress_proyek(p_proyek_id BIGINT UNSIGNED)
            RETURNS DECIMAL(5,2)
            READS SQL DATA
            BEGIN
                DECLARE v_progress DECIMAL(5,2) DEFAULT 0.00;

                SELECT COALESCE(MAX(persentase_progress), 0.00) INTO v_progress
                FROM progress_proyek
                WHERE proyek_id = p_proyek_id;

                RETURN v_progress;
            END
        ');

        DB::unprepared('DROP FUNCTION IF EXISTS fn_status_kesehatan_proyek');
        DB::unprepared("
            CREATE FUNCTION fn_status_kesehatan_proyek(p_proyek_id BIGINT UNSIGNED)
            RETURNS VARCHAR(30)
            READS SQL DATA
            BEGIN
                DECLARE v_status VARCHAR(30);
                DECLARE v_mulai DATE;
                DECLARE v_selesai DATE;
                DECLARE v_aktual DECIMAL(5,2);
                DECLARE v_rencana DECIMAL(5,2);

                SELECT status, tanggal_mulai, tanggal_selesai
                INTO v_status, v_mulai, v_selesai
                FROM proyek
                WHERE id = p_proyek_id
                LIMIT 1;

                SET v_aktual = fn_persentase_progress_proyek(p_proyek_id);

                IF v_status = 'Selesai' OR v_aktual >= 100.00 THEN
                    RETURN 'Selesai';
                END IF;

                IF v_selesai IS NOT NULL AND CURDATE() > v_selesai THEN
                    RETURN 'Terlambat';
                END IF;

                IF v_mulai IS NOT NULL AND v_selesai IS NOT NULL AND v_selesai > v_mulai AND CURDATE() > v_mulai THEN
                    SET v_rencana = (DATEDIFF(CURDATE(), v_mulai) / DATEDIFF(v_selesai, v_mulai)) * 100;
                    IF v_aktual < (v_rencana - 10) THEN
                        RETURN 'Perlu Perhatian';
                    END IF;
                END IF;

                RETURN 'Sesuai Jadwal';
            END
        ");

        // =====================================================================
        // STORED PROCEDURES (3 Prosedur)
        // =====================================================================

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_laporan_rekap_proyek');
        DB::unprepared("
            CREATE PROCEDURE sp_laporan_rekap_proyek(IN p_status VARCHAR(30))
            BEGIN
                SELECT
                    proyek_id,
                    kode_proyek,
                    nama_proyek,
                    nama_klien,
                    nama_pekerjaan,
                    status_proyek,
                    progress_terakhir,
                    fn_status_kesehatan_proyek(proyek_id) AS indikator_jadwal,
                    total_nilai_kontrak_awal,
                    jumlah_dokumen,
                    dokumen_disetujui,
                    jumlah_anggota_tim
                FROM vw_ringkasan_proyek
                WHERE p_status IS NULL
                   OR TRIM(p_status) = ''
                   OR status_proyek = p_status
                ORDER BY proyek_id DESC;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tambah_penugasan_tim');
        DB::unprepared("
            CREATE PROCEDURE sp_tambah_penugasan_tim(
                IN p_project_id BIGINT UNSIGNED,
                IN p_user_id BIGINT UNSIGNED,
                IN p_role_in_project VARCHAR(255),
                IN p_assigned_date DATE,
                IN p_actor_id BIGINT UNSIGNED
            )
            BEGIN
                DECLARE v_existing INT DEFAULT 0;
                DECLARE v_new_id BIGINT UNSIGNED;
                DECLARE v_nama_proyek VARCHAR(150);
                DECLARE v_nama_user VARCHAR(255);

                DECLARE EXIT HANDLER FOR SQLEXCEPTION
                BEGIN
                    ROLLBACK;
                    RESIGNAL;
                END;

                START TRANSACTION;

                SELECT COUNT(*) INTO v_existing
                FROM project_assignments
                WHERE project_id = p_project_id
                  AND user_id = p_user_id
                  AND status = 'active';

                IF v_existing > 0 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Pengguna sudah terdaftar aktif pada proyek ini.';
                END IF;

                INSERT INTO project_assignments (
                    project_id, user_id, role_in_project, assigned_date, status, created_at, updated_at
                ) VALUES (
                    p_project_id, p_user_id, p_role_in_project, p_assigned_date, 'active', NOW(), NOW()
                );

                SET v_new_id = LAST_INSERT_ID();

                SELECT nama_proyek INTO v_nama_proyek FROM proyek WHERE id = p_project_id LIMIT 1;
                SELECT name INTO v_nama_user FROM users WHERE id = p_user_id LIMIT 1;

                IF p_actor_id IS NOT NULL THEN
                    INSERT INTO activity_logs (
                        user_id, activity, description, subject_type, subject_id, ip_address, created_at, updated_at
                    ) VALUES (
                        p_actor_id,
                        'Tambah Penugasan Tim (SP)',
                        CONCAT('Menugaskan ', COALESCE(v_nama_user, 'Staf'), ' ke proyek ', COALESCE(v_nama_proyek, '-')),
                        'ProjectAssignment',
                        v_new_id,
                        'DBMS-PROCEDURE',
                        NOW(),
                        NOW()
                    );
                END IF;

                COMMIT;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rekap_dokumen_per_kategori');
        DB::unprepared("
            CREATE PROCEDURE sp_rekap_dokumen_per_kategori(IN p_proyek_id BIGINT UNSIGNED)
            BEGIN
                SELECT
                    kd.id AS kategori_id,
                    kd.kode_kategori,
                    kd.nama_kategori,
                    COUNT(dp.id) AS total_dokumen,
                    SUM(CASE WHEN dp.status_verifikasi = 'draft' THEN 1 ELSE 0 END) AS jumlah_draft,
                    SUM(CASE WHEN dp.status_verifikasi = 'pending_review' THEN 1 ELSE 0 END) AS jumlah_pending,
                    SUM(CASE WHEN dp.status_verifikasi = 'approved' THEN 1 ELSE 0 END) AS jumlah_approved,
                    SUM(CASE WHEN dp.status_verifikasi IN ('rejected', 'revision_required') THEN 1 ELSE 0 END) AS jumlah_revisi_ditolak
                FROM kategori_dokumen kd
                LEFT JOIN dokumen_proyek dp
                    ON dp.kategori_dokumen_id = kd.id
                    AND (p_proyek_id IS NULL OR p_proyek_id = 0 OR dp.proyek_id = p_proyek_id)
                GROUP BY kd.id, kd.kode_kategori, kd.nama_kategori
                ORDER BY kd.nama_kategori ASC;
            END
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rekap_dokumen_per_kategori');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_tambah_penugasan_tim');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_laporan_rekap_proyek');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_status_kesehatan_proyek');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_persentase_progress_proyek');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_hitung_nilai_kontrak_akhir');
    }
};
