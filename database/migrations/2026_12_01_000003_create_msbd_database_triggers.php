<?php

// [MSBD - TAHAP 3] Database TRIGGER (Otomatisasi Nomor Dokumen, Addendum Kontrak, Status Proyek & Audit Log)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_before_insert_dokumen_proyek');
        DB::unprepared("
            CREATE TRIGGER trg_before_insert_dokumen_proyek
            BEFORE INSERT ON dokumen_proyek
            FOR EACH ROW
            BEGIN
                IF NEW.nomor_dokumen IS NULL OR TRIM(NEW.nomor_dokumen) = '' THEN
                    SET NEW.nomor_dokumen = CONCAT('DOC-', NEW.proyek_id, '-', RIGHT(UUID_SHORT(), 6));
                END IF;

                IF NEW.status_verifikasi IS NULL OR TRIM(NEW.status_verifikasi) = '' THEN
                    SET NEW.status_verifikasi = 'draft';
                END IF;
            END
        ");

        DB::unprepared('DROP TRIGGER IF EXISTS trg_before_insert_contract_addendum');
        DB::unprepared('
            CREATE TRIGGER trg_before_insert_contract_addendum
            BEFORE INSERT ON contract_addendums
            FOR EACH ROW
            BEGIN
                DECLARE v_nilai_kontrak DECIMAL(15,2);

                IF NEW.value_before IS NULL THEN
                    SELECT contract_value INTO v_nilai_kontrak
                    FROM contracts
                    WHERE id = NEW.contract_id
                    LIMIT 1;

                    SET NEW.value_before = COALESCE(v_nilai_kontrak, 0.00);
                END IF;

                IF NEW.value_after IS NOT NULL THEN
                    SET NEW.additional_value = NEW.value_after - NEW.value_before;
                END IF;
            END
        ');

        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_insert_contract_addendum');
        DB::unprepared('
            CREATE TRIGGER trg_after_insert_contract_addendum
            AFTER INSERT ON contract_addendums
            FOR EACH ROW
            BEGIN
                IF NEW.new_end_date IS NOT NULL THEN
                    UPDATE contracts
                    SET end_date = NEW.new_end_date,
                        updated_at = NOW()
                    WHERE id = NEW.contract_id
                      AND NEW.new_end_date > end_date;
                END IF;
            END
        ');

        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_insert_progress_proyek');
        DB::unprepared("
            CREATE TRIGGER trg_after_insert_progress_proyek
            AFTER INSERT ON progress_proyek
            FOR EACH ROW
            BEGIN
                IF NEW.proyek_id IS NOT NULL THEN
                    IF NEW.persentase_progress >= 100 THEN
                        UPDATE proyek
                        SET status = 'Selesai',
                            updated_at = NOW()
                        WHERE id = NEW.proyek_id;
                    ELSEIF NEW.persentase_progress > 0 THEN
                        UPDATE proyek
                        SET status = 'Berjalan',
                            updated_at = NOW()
                        WHERE id = NEW.proyek_id
                          AND status = 'Perencanaan';
                    END IF;
                END IF;
            END
        ");

        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_update_contracts_audit');
        DB::unprepared("
            CREATE TRIGGER trg_after_update_contracts_audit
            AFTER UPDATE ON contracts
            FOR EACH ROW
            BEGIN
                DECLARE v_actor_id BIGINT UNSIGNED;

                IF OLD.contract_value <> NEW.contract_value OR OLD.end_date <> NEW.end_date THEN
                    SELECT id INTO v_actor_id
                    FROM users
                    ORDER BY id ASC
                    LIMIT 1;

                    IF v_actor_id IS NOT NULL THEN
                        INSERT INTO activity_logs (
                            user_id, activity, description, subject_type, subject_id, ip_address, created_at, updated_at
                        ) VALUES (
                            v_actor_id,
                            'Audit Kontrak (Trigger)',
                            CONCAT(
                                'Perubahan kontrak ', NEW.contract_number,
                                ' | Nilai: Rp ', FORMAT(OLD.contract_value, 0), ' -> Rp ', FORMAT(NEW.contract_value, 0),
                                ' | Selesai: ', OLD.end_date, ' -> ', NEW.end_date
                            ),
                            'Contract',
                            NEW.id,
                            'DBMS-TRIGGER',
                            NOW(),
                            NOW()
                        );
                    END IF;
                END IF;
            END
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_update_contracts_audit');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_insert_progress_proyek');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_insert_contract_addendum');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_before_insert_contract_addendum');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_before_insert_dokumen_proyek');
    }
};
