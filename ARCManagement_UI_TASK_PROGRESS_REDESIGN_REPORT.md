# ARCManagement — UI/UX, Progress, Task Automation Report

## Status awal

Implementasi dilakukan pada source code tanpa menjalankan migration, rollback, reset, truncate, delete data, atau perubahan koneksi database. Perubahan sebelumnya di working tree dipertahankan.

Schema aktual yang menjadi batas implementasi:

- `proyek` tidak memiliki `project_type`.
- `project_tasks` tersedia, tetapi `start_date` dan `priority` belum tersedia pada schema aktual yang diperiksa sebelumnya.
- `weekly_documentations`, `weekly_documentation_photos`, dan `laporan_pengawasans` belum tersedia pada schema aktual yang diperiksa sebelumnya.
- Baseline mingguan tersimpan belum tersedia; tanggal mulai/selesai proyek saja bukan baseline yang valid.

## Perubahan yang dilakukan

### Task otomatis dan permission

- Menambahkan `app/Services/ProjectTaskStatusService.php` sebagai sumber tunggal perhitungan status runtime.
- Status `completed` dan `cancelled` memiliki prioritas tertinggi.
- Status menjadi `pending` bila `start_date` tersedia dan belum dimulai.
- Status menjadi `overdue` bila deadline lewat dan task belum selesai/dibatalkan.
- Status selain itu menjadi `in_progress`.
- Kolom metadata completion/cancellation hanya ditulis bila kolom tersebut benar-benar tersedia; tidak ada asumsi schema baru.
- `ProjectTaskRequest` dan controller kini hanya memvalidasi/mengirim `start_date` serta `priority` bila kolomnya tersedia.
- Menambahkan endpoint server-side `complete` dan `cancel` dengan policy:
  - penerima assignment dapat menyelesaikan task;
  - Direktur, Staff Administrasi, dan Staf Teknis dapat membatalkan task;
  - Admin tetap mengikuti `before` policy.
- Filter task `overdue` memakai status runtime dan tidak memaksa kolom database baru.

File terkait: `app/Services/ProjectTaskStatusService.php`, `app/Http/Controllers/ProjectTaskController.php`, `app/Http/Requests/ProjectTaskRequest.php`, `app/Policies/ProjectTaskPolicy.php`, `routes/web.php`, serta view `resources/views/project-task/*`.

### Progress reporting

- Menghapus baseline linear sintetis dari S-curve.
- Grafik hanya memakai `persentase_progress` yang tersimpan sebagai realisasi kumulatif.
- Planned/deviation/pending report ditampilkan sebagai belum tersedia bila baseline valid belum ada.
- Tanggal mulai proyek tetap boleh dipakai untuk indikator minggu berjalan, bukan untuk mengarang target progress.

File terkait: `app/Http/Controllers/ProgressProyekController.php` dan `resources/views/progress-proyek/index.blade.php`.

### Foto dokumentasi

- Halaman dokumentasi memilih proyek pertama secara aman bila filter belum dikirim.
- Ditambahkan galeri foto dengan preview private, caption, minggu, tanggal upload, dan filter tanggal.
- Bila tabel dokumentasi belum ada, halaman tetap berhenti pada fallback informatif dan tidak menjalankan eager loading/query relasi tersebut.
- Upload foto memiliki guard schema sebelum validasi `exists` dijalankan.

File terkait: `app/Http/Controllers/WeeklyDocumentationController.php`, `app/Http/Controllers/WeeklyDocumentationPhotoController.php`, dan `resources/views/weekly-documentation/index.blade.php`.

## Verifikasi

- PHP lint pada seluruh file PHP yang diubah: berhasil.
- `php artisan view:cache`: berhasil.
- `php artisan route:list --path=project-task`: berhasil; route create, complete, cancel, update, show, dan delete terdaftar.
- `git diff --check`: berhasil sebelum formatter.
- `vendor/bin/pint --dirty --format agent`: tidak selesai karena file existing `app/Http/Controllers/ContractController.php` tidak dapat ditulis oleh environment. Tidak ada migration dijalankan.
- Pemeriksaan schema read-only melalui `php artisan db:table` tidak dapat tersambung dari sandbox ke MySQL `127.0.0.1:3306`; tidak ada query write yang dijalankan.
- Test aplikasi tidak dijalankan penuh karena verifikasi koneksi database aktual tidak diizinkan dalam konteks ini dan bootstrap test sebelumnya tidak tersedia secara normal.

## Risiko dan kebutuhan lanjutan

- Aturan `Waiting` baru dapat berjalan penuh setelah `project_tasks.start_date` tersedia.
- Prioritas baru dapat ditampilkan/disaring setelah `project_tasks.priority` tersedia.
- Metadata pelaksana/waktu/alasan cancel-complete belum disimpan bila kolomnya belum ada; implementasi sengaja tidak mengubah database aktual.
- Baseline S-curve memerlukan sumber target mingguan yang tersimpan. Migration atau desain baseline harus ditinjau dan dijalankan terpisah setelah backup, validasi dependency, dan persetujuan.
- Fitur laporan pengawasan dan dokumentasi mingguan tetap source-ready, tetapi fallback aktif selama tabel aktual belum tersedia.

## Status kesiapan

**READY untuk dicoba pada halaman yang didukung schema aktual**, tanpa migration database aktual.

**NOT READY untuk mengaktifkan seluruh fitur otomatisasi penuh** sampai migration schema task, baseline progress, dokumentasi mingguan, dan laporan pengawasan ditinjau serta dijalankan secara terkontrol pada database testing/staging.
