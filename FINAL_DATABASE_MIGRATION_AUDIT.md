# FINAL DATABASE MIGRATION AUDIT

**Project:** ARCManagement  
**Database:** `arcmanagement` (MySQL 8.4.3)  
**Branch:** `integration/master-data-progress`  
**Audit mode:** Read-only. No migration, destructive database command, branch operation, or source-code change was performed.

## A. Ringkasan kondisi database

Database aktual sudah memiliki 24 migration pada tabel `migrations`; 14 migration lokal masih Pending. Schema dasar dan foreign key utama sudah tersedia, tetapi fitur terbaru pada source code masih membutuhkan sejumlah kolom dan lima tabel yang belum ada. Database berisi data aktif pada `users`, `proyek`, `klien`, `jenis_pekerjaan`, `contracts`, `project_assignments`, dan `dokumen_proyek`.

Kesimpulan audit: **NOT READY** menjalankan seluruh migration Pending secara langsung pada database aktual. Migration harus dijalankan dalam urutan terkontrol setelah memastikan versi file migration yang akan dieksekusi sudah final dan diuji pada salinan database.

## B. 14 migration Pending dan risikonya

| Migration | Risiko utama |
|---|---|
| `2026_11_14_035458_add_avatar_to_users_table` | Menambah kolom avatar; aman bila guarded, tetapi gagal bila kolom sudah ada. |
| `2026_11_16_000000_add_contract_assignment_module_fields` | Menambah kolom contracts, addendums, assignments, tasks; risiko duplicate column/index dan urutan FK bila schema sebagian sudah berubah. |
| `2026_11_18_071733_add_anggaran_and_unique_names_to_master_data` | Menambah `proyek.anggaran` dan unique master-data indexes; dapat gagal jika data duplikat atau index sudah ada. |
| `2026_11_26_220912_create_checklist_items_table` | Membuat tabel baru; perlu aman terhadap tabel yang sudah ada dan FK ke proyek/users. |
| `2026_11_26_220913_create_user_reports_table` | Membuat tabel baru yang dipakai controller/model; perlu validasi FK dan urutan tabel induk. |
| `2026_11_26_220914_create_weekly_documentations_table` | Membuat tabel baru; diperlukan oleh controller dan relasi dokumentasi mingguan. |
| `2026_11_26_220915_create_weekly_documentation_photos_table` | Bergantung pada `weekly_documentations`; urutan wajib benar. |
| `2026_11_26_220921_add_arc_project_fields_to_proyek_table` | Menambah field proyek; duplicate column dan NOT NULL/default harus diperiksa terhadap data dua proyek yang sudah ada. |
| `2026_11_27_004721_create_laporan_pengawasans_table` | Membuat tabel baru; controller/model sudah menggunakannya, sehingga kegagalan membuat tabel menyebabkan error runtime. |
| `2026_11_27_025243_add_drive_url_to_progress_proyek_table` | Menambah `drive_url`; aman hanya jika guarded dan tipe/nullability konsisten. |
| `2026_11_27_050022_add_document_workflow_fields_to_dokumen_proyeks_table` | Menambah `nomor_dokumen`/`drive_url`, mengubah nullable kategori, dan unique index; `change()`/index dapat gagal atau menolak data duplikat. |
| `2026_11_27_050025_add_profile_fields_to_users_table` | Menambah phone/status/profile fields; sebagian controller sudah mengisi field tersebut. Risiko duplicate column dan NOT NULL tanpa default. |
| `2026_11_28_124030_add_birth_fields_to_users_table` | Menambah `tempat_lahir`/`tanggal_lahir`; duplicate column risk pada partial migration. |
| `2026_11_28_124318_reconcile_arcmanagement_schema_drift` | Reconcile lintas tabel; paling berisiko karena mencampur add-column, backfill, perubahan nullability, dan pembuatan tabel. `down()` no-op sehingga rollback tidak memulihkan schema. |

## C. Schema aktual dibanding kebutuhan kode

| Area | Aktual | Dibutuhkan source code |
|---|---|---|
| `users` | Hanya field dasar + `role_id` | avatar, phone, status, jabatan, gender, keahlian, tempat/tanggal lahir, serta field profile yang dirujuk model/controller |
| `roles` | `nama_role`, tanpa `name` | Kode kompatibilitas memetakan `name` ke `nama_role`; tidak perlu kolom duplikat bila accessor dipakai |
| `proyek` | Field dasar, cover, status | `anggaran`, `nama_kegiatan`, `instansi`, `lokasi`, `waktu_pengerjaan`, `nama_kontrak`, `nilai_kontrak`, `project_type`, `drive_url` |
| `contracts` | Field kontrak dasar | `file_path`, `file_name` |
| `contract_addendums` | Field addendum dasar | `value_before`, `value_after`, `new_end_date`, `file_path`, `file_name` |
| `project_assignments` | Tanpa status | `status` |
| `project_tasks` | Tanpa start date/priority | `start_date`, `priority` |
| `progress_proyek` | Sudah ada, tanpa drive URL | `drive_url` |
| `dokumen_proyek` | Relasi dasar + deskripsi | `nomor_dokumen`, `drive_url`; kategori harus tetap kompatibel dengan data existing |
| `system_configs` | Memiliki format baru dan legacy sekaligus | kode memakai `config_key/config_value`; data legacy memakai `nama_pengaturan/nilai` |
| Tabel baru | Belum ada | `checklist_items`, `user_reports`, `weekly_documentations`, `weekly_documentation_photos`, `laporan_pengawasans` |

## D. Tabel/kolom belum sinkron

Belum sinkron: seluruh field pada tabel di atas yang disebut pada kolom “Dibutuhkan source code”, serta lima tabel baru. `proyek`, `progress_proyek`, `dokumen_proyek`, dan `users` adalah titik risiko runtime paling langsung karena sudah dirujuk controller/model aktif.

Data existing tidak menunjukkan orphan pada `users.role_id`, `proyek.klien_id`, atau `proyek.jenis_pekerjaan_id`. Tidak ditemukan duplicate `nama_klien` atau `nama_pekerjaan` pada data saat audit, tetapi unique index tetap harus diverifikasi ulang tepat sebelum dibuat.

## E. Audit khusus `system_configs`

Schema aktual memiliki:

- `config_key` nullable dan unique;
- `config_value` nullable;
- `description` nullable;
- `updated_by` nullable dengan FK ke `users`;
- legacy `nama_pengaturan` **NOT NULL**;
- legacy `nilai` nullable.

Kode terbaru menggunakan `config_key/config_value` dan `firstOrCreate` berdasarkan `config_key`. Strategi kompatibilitas yang aman harus:

1. menambah kolom baru hanya bila belum ada;
2. mengisi `config_key` dari `nama_pengaturan` dan `config_value` dari `nilai` hanya untuk baris yang masih NULL;
3. tidak menghapus atau mengosongkan kolom legacy;
4. mengubah `nama_pengaturan` menjadi nullable sebelum menyisipkan row yang hanya memakai format baru, atau selalu memberi nilai legacy saat insert;
5. memeriksa duplicate `config_key` sebelum unique index/constraint digunakan.

Jika `nama_pengaturan` tetap NOT NULL tanpa default, insert config baru yang hanya mengisi `config_key/config_value` dapat gagal. Reconcile saat ini mengakomodasi kondisi ini dengan perubahan nullability, tetapi tetap perlu diuji pada clone database dan dicatat bahwa `down()`-nya tidak melakukan rollback.

## F. Foreign key, index, tipe data, dan migration order

FK aktual yang diperiksa menggunakan pasangan `BIGINT UNSIGNED` yang kompatibel. Relasi utama meliputi users→roles, proyek→klien/jenis pekerjaan, contracts→proyek, addendums→contracts, assignments→proyek/users, tasks→assignments, progress→proyek/users, dokumen→proyek/kategori/progress, versi→dokumen/users, activity logs→users, dan system configs→users.

Index unik aktual: `users.email`, `proyek.kode_proyek`, `contracts.contract_number`, `contract_addendums.addendum_number`, `system_configs.config_key`, `kategori_dokumen.nama_kategori`, dan pasangan `versi_dokumen(dokumen_proyek_id, nomor_versi)`. Unique index master data belum ada pada saat audit.

Urutan aman secara dependency: users/profile → master-data additions → project additions → contract/addendum/assignment/task additions → progress/document additions → tabel checklist/reports/weekly docs → weekly photos → inspection reports → reconcile terakhir. Migration reconciliation sebaiknya menjadi safety net terakhir, bukan pengganti pemeriksaan migration individual.

## G. Potensi kegagalan migration

- Migration non-idempotent dapat gagal pada duplicate column/table/index/FK ketika database sebagian sudah berubah.
- Unique index dapat gagal bila data duplikat masuk sebelum constraint dibuat.
- `change()` dapat menghilangkan modifier yang tidak dinyatakan ulang; perubahan nullable/default/type harus eksplisit.
- Menambah kolom NOT NULL tanpa default pada tabel berisi data dapat gagal.
- FK baru dapat gagal jika data orphan atau tipe signed/unsigned berbeda.
- Tabel child yang dibuat sebelum parent atau FK yang dibuat terlalu awal menyebabkan dependency failure.
- Reconcile melakukan banyak operasi lintas domain sehingga kegagalan di tengah dapat meninggalkan schema setengah berubah.
- `down()` reconcile no-op; rollback migration tidak aman sebagai mekanisme pemulihan.

## H. Data-loss risk

Risiko data loss langsung terutama berasal dari perubahan tipe/nullability, penghapusan/rename legacy columns, dan rollback yang tidak simetris. Pada `system_configs`, menghapus `nama_pengaturan/nilai` berisiko menghilangkan data legacy. Pada dokumen/proyek/user, perubahan destructive atau overwrite tanpa backfill selektif berisiko kehilangan metadata. Audit tidak menemukan perintah drop/truncate/delete pada database karena migration tidak dijalankan.

## I. Rekomendasi urutan perbaikan/migration

1. Bekukan versi migration dan buat backup/clone database.
2. Validasi duplicate data dan existing columns/indexes/FKs pada clone.
3. Jalankan migration guarded per kelompok dependency, mulai dari kolom users/master data.
4. Jalankan project, contract, progress, dan document additions.
5. Buat tabel baru parent-to-child: weekly documentation lalu photos.
6. Jalankan reconcile terakhir sebagai verifikasi, bukan sebagai satu-satunya perubahan.
7. Verifikasi `system_configs` dengan data legacy dan insert config-key-only.
8. Jalankan test, route check, schema check, dan smoke test controller setelah migration pada clone.

## J. Status readiness

**NOT READY** untuk menjalankan 14 migration Pending langsung pada database aktual.

Alasan utama: schema aktual masih tertinggal dari kode pada beberapa tabel inti dan lima tabel baru; database sudah berisi data; ada migration lintas domain dengan risiko partial-state; `system_configs.nama_pengaturan` masih NOT NULL; dan reconcile memiliki rollback no-op.

## K. Langkah perbaikan minimal

- Pertahankan guard `hasTable`/`hasColumn`/index existence pada migration yang akan dijalankan terhadap database sebagian ter-migrate.
- Pastikan semua kolom baru nullable atau memiliki default aman ketika tabel sudah berisi data.
- Validasi duplicate values sebelum unique index master data dan `dokumen_proyek.nomor_dokumen` dibuat.
- Pertahankan kolom legacy `system_configs`, backfill hanya saat target NULL, dan longgarkan `nama_pengaturan` sebelum format baru dipakai.
- Pastikan tipe semua FK `foreignId`/`BIGINT UNSIGNED` konsisten dan parent migration mendahului child.
- Hindari drop/rename kolom legacy sampai seluruh pemakaian kode dan data migrasi telah diverifikasi.
- Uji pada clone database; jangan menggunakan `migrate:fresh` terhadap database berisi data.

## L. Bukti dan batas audit

Audit menggunakan tabel `migrations`, schema/foreign-key/index metadata, row/orphan/duplicate checks, seluruh migration lokal yang terdeteksi Pending, serta model, controller, request, service, seeder, route, dan query relevan. Tidak ada migration atau perintah destructive yang dijalankan. Laporan ini adalah rekomendasi readiness berbasis bukti snapshot database saat audit, bukan persetujuan untuk langsung menjalankan migration di production.
