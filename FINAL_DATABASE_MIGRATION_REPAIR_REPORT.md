# FINAL DATABASE MIGRATION REPAIR REPORT

**Project:** ARCManagement  
**Database:** `arcmanagement` / MySQL 8.4.3  
**Branch:** `integration/master-data-progress`  
**Repair mode:** Source-code repair only. Database aktual tidak diubah.

## 1. Status awal

Audit awal menemukan 14 migration Pending pada database yang sudah berisi data dan sudah memiliki 24 migration Ran. Schema aktual tertinggal dari source code pada profile users, field proyek, kontrak/addendum/assignment/task, progress, dokumen, serta tabel fitur checklist/report/dokumentasi mingguan/laporan pengawasan.

Masalah paling sensitif adalah `system_configs`: database memiliki kolom legacy `nama_pengaturan` yang `NOT NULL` dan `nilai`, sementara source code terbaru menggunakan `config_key/config_value`. Migration reconcile sebelumnya melakukan backfill dan perubahan schema dalam satu migration lintas domain, dan beberapa migration tidak memeriksa index/constraint yang mungkin sudah ada.

Database aktual tetap read-only selama repair. Tidak dijalankan `migrate`, `migrate:fresh`, `migrate:rollback`, `migrate:reset`, truncate, drop, delete, branch operation, commit, atau push.

## 2. Root cause setiap masalah

### 2.1 Migration feature dan reconcile memiliki tanggung jawab tumpang tindih

Migration feature menambah kolom/tabel secara individual, sedangkan `reconcile_arcmanagement_schema_drift` mengulang banyak operasi yang sama. Guard `hasColumn`/`hasTable` mengurangi duplicate-column/table pada sebagian kasus, tetapi tidak otomatis melindungi index unik, foreign key, atau perubahan nullability.

### 2.2 Unique index ditambahkan tanpa mendeteksi index ekuivalen

Migration master data sebelumnya hanya memeriksa nama index tertentu. Pada schema parsial, unique index yang sama dapat sudah ada dengan nama berbeda sehingga migration tetap mencoba membuat index kedua. Hal serupa terjadi pada `dokumen_proyek.nomor_dokumen`.

### 2.3 Backfill `system_configs` berpotensi mendahului constraint

Jika `config_key` belum ada, menambahnya langsung dengan `unique()` sebelum backfill dapat gagal ketika legacy `nama_pengaturan` memiliki duplicate value. Selain itu, insert config-key-only gagal pada schema aktual selama `nama_pengaturan` masih NOT NULL.

### 2.4 Compatibility hanya ada di migration, bukan di jalur runtime

`SystemConfigController` sebelumnya selalu `firstOrCreate` menggunakan `config_key` dan tidak mencari row legacy atau memberi nilai `nama_pengaturan`. Pada database aktual, ini dapat menghasilkan insert error atau membuat row compatibility yang tidak konsisten.

### 2.5 Rollback migration dokumen tidak aman untuk schema parsial

`down()` sebelumnya selalu menjatuhkan unique index, kolom, dan mengubah `kategori_dokumen_id` menjadi NOT NULL tanpa memeriksa keberadaan objek. Ini dapat gagal ketika hanya sebagian `up()` sudah berjalan dan dapat memaksa perubahan destructive pada data existing.

## 3. Migration yang diperbaiki

### `database/migrations/2026_11_18_071733_add_anggaran_and_unique_names_to_master_data.php`

- Pemeriksaan unique index sekarang berdasarkan kombinasi `unique=true` dan kolom target, bukan hanya nama index.
- Duplicate data tetap menyebabkan migration berhenti dengan pesan eksplisit; tidak ada penghapusan atau deduplikasi otomatis.

### `database/migrations/2026_11_27_050022_add_document_workflow_fields_to_dokumen_proyeks_table.php`

- Memastikan tabel parent tersedia sebelum perubahan.
- Menambah kolom tanpa implicit unique index, lalu memeriksa unique index ekuivalen sebelum membuatnya.
- Perubahan nullable kategori dilakukan setelah kolom tersedia.
- `down()` memeriksa table/column/index dan menggunakan nama index aktual; tidak lagi gagal hanya karena sebagian objek tidak ada.
- Data dokumen tidak dihapus selama repair.

### `database/migrations/2026_11_28_124318_reconcile_arcmanagement_schema_drift.php`

- `system_configs.config_key` ditambahkan nullable tanpa unique index terlebih dahulu.
- Backfill dari `nama_pengaturan` dan `nilai` tetap selektif hanya untuk target NULL.
- Duplicate `config_key` dideteksi dan menghentikan migration secara eksplisit sebelum unique index dibuat.
- Unique index ekuivalen dideteksi berdasarkan metadata index, sehingga tidak membuat duplicate index.
- Kolom legacy tetap dipertahankan dan `nama_pengaturan` baru dilonggarkan setelah backfill.

## 4. File source code yang berubah pada repair ini

- `app/Http/Controllers/SystemConfigController.php`
- `app/Models/SystemConfig.php`
- `database/migrations/2026_11_18_071733_add_anggaran_and_unique_names_to_master_data.php`
- `database/migrations/2026_11_27_050022_add_document_workflow_fields_to_dokumen_proyeks_table.php`
- `database/migrations/2026_11_28_124318_reconcile_arcmanagement_schema_drift.php`

Worktree sudah memiliki perubahan lain dari pekerjaan sebelumnya. Perubahan tersebut dipertahankan dan tidak dianggap sebagai perubahan baru pada repair ini.

## 5. Detail compatibility `system_configs`

`SystemConfig` kini mengizinkan mass assignment untuk `nama_pengaturan` dan `nilai`. Controller:

1. mencari `config_key = app_name`;
2. fallback mencari `nama_pengaturan = app_name`;
3. saat membuat row baru, mengisi kolom legacy hanya bila kolom tersebut memang ada;
4. melakukan backfill runtime untuk `config_key`/`config_value` dari row legacy yang ditemukan;
5. mempertahankan nilai legacy dan tidak menghapus row/data.

Dengan ini, code dapat berjalan pada schema aktual sebelum migration reconcile dijalankan, dan tetap kompatibel dengan schema fresh yang hanya memiliki kolom canonical.

## 6. Dependency order terbaru

Urutan dependency yang direkomendasikan tetap:

1. `add_avatar_to_users_table`
2. `add_contract_assignment_module_fields`
3. `add_anggaran_and_unique_names_to_master_data`
4. `create_checklist_items_table`
5. `create_user_reports_table`
6. `create_weekly_documentations_table`
7. `create_weekly_documentation_photos_table`
8. `add_arc_project_fields_to_proyek_table`
9. `create_laporan_pengawasans_table`
10. `add_drive_url_to_progress_proyek_table`
11. `add_document_workflow_fields_to_dokumen_proyeks_table`
12. `add_profile_fields_to_users_table`
13. `add_birth_fields_to_users_table`
14. `reconcile_arcmanagement_schema_drift`

Parent tables (`users`, `roles`, `proyek`, `contracts`, `project_assignments`, `progress_proyek`, `kategori_dokumen`, dan `dokumen_proyek`) harus sudah ada. Tabel weekly photos harus sesudah weekly documentations.

## 7. Hasil pemeriksaan

- PHP lint seluruh `app`, `database/migrations`, dan `tests`: **PASS — 128 file**.
- `git diff --check`: **PASS**.
- Feature test `tests/Feature/CriticalRepairTest.php`: **BLOCKED sebelum test berjalan** karena PHPUnit tidak dapat membuka `vendor/autoload.php`. `phpunit.xml` memang mengarahkan test ke SQLite `:memory:`, tetapi runner belum mencapai bootstrap/test execution.
- `vendor/bin/pint --dirty --format agent`: **BLOCKED** karena Pint tidak memiliki izin menulis ke existing `app/Http/Controllers/ContractController.php`. Tidak ada perubahan permission yang dilakukan.
- Pemeriksaan database aktual: hanya read-only evidence dari audit sebelumnya; tidak ada schema/data mutation pada repair ini.

## 8. Risiko yang masih tersisa

- 14 migration masih Pending dan belum divalidasi melalui execution pada clone/backup database.
- Migration lain yang sudah tercatat Ran tidak diubah; apabila schema Ran berbeda dari file lokal, fresh install dan upgrade path perlu diuji terpisah.
- Beberapa `down()` migration penambahan kolom tetap berpotensi destructive jika dipakai setelah kolom berisi data. Rollback production tidak boleh dianggap sebagai backup.
- Unique index master data dan nomor dokumen tetap akan menolak duplicate non-NULL value; migration sengaja berhenti agar data tidak dihapus otomatis.
- Reconcile masih merupakan migration lintas domain dan perlu diuji pada clone dengan beberapa kondisi schema parsial.
- Test runner dan Pint memerlukan perbaikan permission/runtime environment sebelum hasil test/format dapat dijadikan bukti penuh.

## 9. Langkah manual yang wajib dilakukan

1. Buat backup dan clone database aktual.
2. Verifikasi kembali duplicate values untuk `klien.nama_klien`, `jenis_pekerjaan.nama_pekerjaan`, `system_configs.config_key`, dan `dokumen_proyek.nomor_dokumen` pada clone.
3. Jalankan migration hanya pada clone dengan urutan dependency di atas; jangan pada database aktual sebelum hasil diverifikasi.
4. Verifikasi foreign key, index, nullability, dan row count setelah setiap kelompok migration.
5. Jalankan feature test setelah masalah `vendor/autoload.php`/permission diperbaiki.
6. Jalankan Pint pada environment yang dapat menulis ke worktree.
7. Setelah validasi dan backup disetujui, rencanakan deployment migration terkontrol oleh operator database.

## 10. Status kesiapan migration database

**NOT READY untuk database aktual.**

Source code bermasalah yang dapat diperbaiki tanpa menyentuh database sudah diperbaiki, tetapi kesiapan migration belum dapat dinyatakan karena migration belum diuji pada clone database yang terisolasi, test runner terblokir sebelum bootstrap, dan database aktual berisi data. Repair ini sengaja tidak memaksa migration, tidak menghapus data duplicate, dan tidak menyamarkan konflik constraint.
