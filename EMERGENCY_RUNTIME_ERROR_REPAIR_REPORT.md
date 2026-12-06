# Emergency Runtime Error Repair Report

**Project:** ARCManagement  
**Database:** `arcmanagement`  
**Mode:** Source-code repair only; database aktual tidak diubah.

## Error dan root cause

| Error | Root cause terverifikasi |
|---|---|
| `user_reports` tidak ada | `UserReportController` selalu query model saat tabel belum tersedia; migration `2026_11_26_220913_create_user_reports_table.php` masih Pending. |
| `proyek.project_type` tidak ada | Schema aktual hanya memiliki `jenis_pekerjaan_id` dan `status`; controller laporan pengawasan masih query `project_type`. |
| `users.phone`/`users.status` tidak ada | Controller dan seeder selalu memasukkan kedua field, walaupun migration profile users belum dijalankan. |
| `project_assignments.status` tidak ada | Request validation dan controller/filter memakai status, sedangkan schema aktual hanya memiliki `project_id`, `user_id`, `role_in_project`, dan `assigned_date`. |

Schema read-only aktual juga mengonfirmasi tabel `user_reports` tidak ada, `project_type` tidak ada, `phone/status` users tidak ada, dan `status` assignment tidak ada.

## File yang diperbaiki

- `app/Models/User.php`
- `app/Http/Controllers/UserController.php`
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/UserReportController.php`
- `app/Http/Controllers/LaporanPengawasanController.php`
- `app/Http/Controllers/ProjectAssignmentController.php`
- `app/Http/Requests/ProjectAssignmentRequest.php`
- `app/Http/Requests/ProfileUpdateRequest.php`
- `database/seeders/DatabaseSeeder.php`
- `database/seeders/TestingAccountsSeeder.php`
- `resources/views/reports/index.blade.php`
- `resources/views/laporan-pengawasan/index.blade.php`

## Perubahan konkret

### User reports

- Halaman Reports memeriksa keberadaan `user_reports` sebelum query.
- Jika tabel belum ada, halaman tetap tampil dengan pesan schema belum siap dan daftar kosong.
- Store/update/delete tidak lagi melakukan model query sebelum guard tabel.
- Fitur tidak dihapus; akan aktif normal setelah tabel tersedia.

### Project type dan laporan pengawasan

- Laporan pengawasan tidak lagi query `project_type` jika kolom belum ada.
- Halaman menampilkan fallback informatif dan daftar kosong.
- Tidak dibuat mapping palsu dari `jenis_pekerjaan_id` karena nilai master aktual seperti `Interior Design` dan `Revitalisasi` tidak membuktikan kategori `Perencanaan/Pengawasan`.
- Projects tetap memakai guard yang sudah ada untuk `project_type` dan fallback status.

### Users phone/status

- `User::databaseHasColumn()` menjadi pemeriksaan schema terpusat.
- User create/update dan profile hanya memvalidasi/mengirim `phone` atau `status` bila kolom tersedia.
- Seeder tidak lagi mengirim field yang belum tersedia.
- Data existing tidak diubah.

### Project assignments

- Filter status hanya dijalankan jika kolom tersedia.
- Validation dan unique rule tidak lagi memaksa `status = active` pada schema aktual.
- Saat status belum tersedia, uniqueness assignment dibatasi berdasarkan `project_id` dan `user_id` tanpa mengubah data.

## Hasil verifikasi

- PHP lint seluruh file PHP yang diubah: **PASS**.
- `git diff --check`: **PASS**.
- Blade cache: **PASS**.
- Route list: **PASS**.
- Read-only schema verification: **PASS**, objek/kolom bermasalah memang belum tersedia.
- PHPUnit terisolasi: **BLOCKED sebelum test berjalan** karena PHPUnit tidak dapat membuka `vendor/autoload.php`.
- Pint: **BLOCKED** karena permission write pada file controller existing.

## Migration yang masih diperlukan

Migration berikut tetap diperlukan untuk mengaktifkan fitur penuh, tetapi **tidak dijalankan**:

- `2026_11_26_220913_create_user_reports_table.php`
- `2026_11_26_220921_add_arc_project_fields_to_proyek_table.php` untuk `project_type` bila klasifikasi resmi memang disetujui.
- `2026_11_16_000000_add_contract_assignment_module_fields.php` untuk `project_assignments.status`.
- `2026_11_27_050025_add_profile_fields_to_users_table.php` untuk profile fields users.

Migration harus diuji pada clone/backup database terlebih dahulu.

## Status halaman

- Dashboard: **siap dicoba** untuk empat error ini.
- Projects: **siap dicoba**.
- Reports: **siap dicoba dengan fallback informatif** sampai tabel tersedia.
- Laporan Pengawasan: **siap dicoba dengan fallback informatif** sampai tabel dan klasifikasi tersedia.
- Team/User Management: **siap dicoba tanpa insert kolom yang belum tersedia**.
- Project Assignment: **siap dicoba tanpa query `status` yang belum tersedia**.

Tidak ada migration, perubahan database aktual, operasi destructive, atau operasi Git yang dijalankan.
