-- [MSBD - TAHAP 5] DCL (Manajemen User & Hak Akses DBMS) dan TCL (Kontrol Transaksi)

USE arcmanagement;

-- =====================================================================
-- BAGIAN 1: DCL (CREATE USER, GRANT, REVOKE, SHOW GRANTS)
-- =====================================================================

-- 1. Membuat akun user database sesuai role aplikasi
CREATE USER IF NOT EXISTS 'arc_admin'@'localhost' IDENTIFIED BY 'ArcAdmin#2026';
CREATE USER IF NOT EXISTS 'arc_direktur'@'localhost' IDENTIFIED BY 'ArcDirektur#2026';
CREATE USER IF NOT EXISTS 'arc_staff_admin'@'localhost' IDENTIFIED BY 'ArcStaff#2026';
CREATE USER IF NOT EXISTS 'arc_lapangan'@'localhost' IDENTIFIED BY 'ArcLapangan#2026';

-- 2. GRANT hak akses sesuai matriks wewenang masing-masing role
GRANT ALL PRIVILEGES ON arcmanagement.* TO 'arc_admin'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.* TO 'arc_direktur'@'localhost';
GRANT EXECUTE ON PROCEDURE arcmanagement.sp_laporan_rekap_proyek TO 'arc_direktur'@'localhost';
GRANT EXECUTE ON FUNCTION arcmanagement.fn_status_kesehatan_proyek TO 'arc_direktur'@'localhost';

GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.klien TO 'arc_staff_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.proyek TO 'arc_staff_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.contracts TO 'arc_staff_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.contract_addendums TO 'arc_staff_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.dokumen_proyek TO 'arc_staff_admin'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.versi_dokumen TO 'arc_staff_admin'@'localhost';
GRANT SELECT ON arcmanagement.vw_ringkasan_proyek TO 'arc_staff_admin'@'localhost';
GRANT EXECUTE ON PROCEDURE arcmanagement.sp_tambah_penugasan_tim TO 'arc_staff_admin'@'localhost';

GRANT SELECT ON arcmanagement.proyek TO 'arc_lapangan'@'localhost';
GRANT SELECT ON arcmanagement.vw_ringkasan_proyek TO 'arc_lapangan'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON arcmanagement.progress_proyek TO 'arc_lapangan'@'localhost';
GRANT SELECT, INSERT, UPDATE ON arcmanagement.laporan_pengawasans TO 'arc_lapangan'@'localhost';
GRANT SELECT, INSERT, UPDATE ON arcmanagement.weekly_documentations TO 'arc_lapangan'@'localhost';
GRANT SELECT, INSERT, UPDATE ON arcmanagement.weekly_documentation_photos TO 'arc_lapangan'@'localhost';

-- 3. REVOKE mencabut hak DELETE pada Direktur & User Lapangan
REVOKE DELETE ON arcmanagement.* FROM 'arc_direktur'@'localhost';
REVOKE DELETE ON arcmanagement.progress_proyek FROM 'arc_lapangan'@'localhost';

FLUSH PRIVILEGES;

-- 4. Cek daftar hak akses hasil GRANT & REVOKE (untuk screenshot laporan)
SHOW GRANTS FOR 'arc_direktur'@'localhost';
SHOW GRANTS FOR 'arc_staff_admin'@'localhost';
SHOW GRANTS FOR 'arc_lapangan'@'localhost';


-- =====================================================================
-- BAGIAN 2: TCL (START TRANSACTION, SAVEPOINT, ROLLBACK, COMMIT)
-- =====================================================================

-- Simulasi transaksi multi-langkah dengan SAVEPOINT & ROLLBACK
START TRANSACTION;

INSERT INTO klien (nama_klien, jenis_client, alamat, created_at, updated_at)
VALUES ('PT Simulasi Konstruksi Utama', 'Swasta', 'Medan', NOW(), NOW());

SAVEPOINT sp_klien_tersimpan;

-- Perubahan kedua yang dibatalkan sebagian ke titik SAVEPOINT
INSERT INTO klien (nama_klien, jenis_client, alamat, created_at, updated_at)
VALUES ('PT Data Salah Input', 'Lainnya', 'Medan', NOW(), NOW());

ROLLBACK TO SAVEPOINT sp_klien_tersimpan;

-- Batalkan seluruh simulasi agar data uji tidak mengotori tabel asli
-- (Ganti menjadi COMMIT; jika ingin menyimpan permanen)
ROLLBACK;
