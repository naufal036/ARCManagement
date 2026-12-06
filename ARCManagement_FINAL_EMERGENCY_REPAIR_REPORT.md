# ARCManagement — Final Emergency Repair Report

## Scope

Perbaikan difokuskan pada Foto Dokumentasi dan Laporan Pengawasan, dengan pemeriksaan regresi ringan pada Progress, Projects, route, storage, dan schema compatibility. Perubahan lokal sebelumnya dipertahankan.

## Root cause

1. Foto Dokumentasi sebelumnya hanya memiliki gallery dasar dan belum mendukung multi-upload, filter minggu/search, uploader metadata, download private, serta guard route ketika tabel belum tersedia.
2. Laporan Pengawasan memblokir seluruh modul berdasarkan `proyek.project_type`, padahal kolom tersebut memang tidak ada pada schema aktual. Dependency itu tidak diperlukan untuk menyimpan laporan.
3. Migration laporan hanya memiliki field dasar dan belum mencakup progress fisik/jadwal, temuan, rekomendasi, material/peralatan, checklist terpisah, dan timestamp submit.
4. Route model binding dapat mencoba query tabel dokumentasi/laporan sebelum controller sempat memberikan pesan schema-safe.

## Implementasi Foto Dokumentasi

- Gallery responsive dengan project selector, summary proyek, jumlah foto, filter tanggal, minggu, dan pencarian caption.
- Multi-upload foto dengan validasi JPG/JPEG/PNG/WEBP maksimal 5 MB per file.
- Metadata caption, periode minggu, tanggal upload, dan uploader bila kolom `uploaded_by` sudah tersedia.
- Penyimpanan memakai disk `private`.
- Preview dan download melalui endpoint authorization-aware.
- Delete/update tetap memeriksa assignment proyek atau role manager.
- Direct access ke route detail/foto tidak menjalankan query ketika tabel belum tersedia; controller mengembalikan status schema yang jelas.
- Tidak ada foto dummy atau data sintetis.

File utama:

- `app/Http/Controllers/WeeklyDocumentationController.php`
- `app/Http/Controllers/WeeklyDocumentationPhotoController.php`
- `app/Models/WeeklyDocumentation.php`
- `app/Models/WeeklyDocumentationPhoto.php`
- `resources/views/weekly-documentation/index.blade.php`
- `resources/views/weekly-documentation/show.blade.php`
- `routes/web.php`

## Implementasi Laporan Pengawasan

- Dashboard laporan dengan total, draft, submitted/approved, project scope, progress proyek, dan latest reports.
- Filter proyek, jenis periode, dan status.
- Form create/edit dengan periode, tipe laporan, progress fisik, progress jadwal, rencana, kegiatan selesai, kendala, rekomendasi, material/peralatan, catatan, checklist keselamatan/mutu/kebersihan, status workflow, dan multi-upload foto.
- Draft dan Diajukan didukung; `submitted_at` diisi saat submit bila kolom tersedia.
- Detail laporan menampilkan project summary, KPI, checklist, temuan, rekomendasi, foto private, dan tombol print browser.
- Foto laporan disimpan dalam JSON `photo_references` dengan path private; preview dilindungi policy.
- Policy tidak lagi mensyaratkan `project_type`; akses didasarkan pada manager atau assignment proyek.
- Route binding diubah menjadi lookup guarded agar tabel yang belum tersedia tidak menyebabkan query prematur.

File utama:

- `app/Http/Controllers/LaporanPengawasanController.php`
- `app/Models/LaporanPengawasan.php`
- `app/Policies/LaporanPengawasanPolicy.php`
- `resources/views/laporan-pengawasan/index.blade.php`
- `resources/views/laporan-pengawasan/create.blade.php`
- `resources/views/laporan-pengawasan/edit.blade.php`
- `resources/views/laporan-pengawasan/show.blade.php`
- `routes/web.php`

## Migration source

Migration baru yang disiapkan:

- `database/migrations/2026_11_29_120000_add_advanced_reporting_fields.php`

Migration ini additive dan idempotent terhadap kolom yang diperiksa. Isinya:

- `weekly_documentation_photos.uploaded_by` nullable dengan foreign key users.
- `laporan_pengawasans.physical_progress`.
- `laporan_pengawasans.schedule_progress`.
- `laporan_pengawasans.issues`.
- `laporan_pengawasans.recommendations`.
- `laporan_pengawasans.materials_equipment`.
- `laporan_pengawasans.safety_checklist`.
- `laporan_pengawasans.quality_checklist`.
- `laporan_pengawasans.cleanliness_checklist`.
- `laporan_pengawasans.submitted_at`.

Dependency order yang diperlukan kemudian:

1. `users`, `proyek`, dan `project_assignments`.
2. `2026_11_26_220914_create_weekly_documentations_table.php`.
3. `2026_11_26_220915_create_weekly_documentation_photos_table.php`.
4. `2026_11_27_004721_create_laporan_pengawasans_table.php`.
5. `2026_11_29_120000_add_advanced_reporting_fields.php`.

Tidak ada migration yang dijalankan pada database aktual. Setelah backup dan verifikasi database testing/staging, perintah yang dapat dijalankan manual adalah:

```text
php artisan migrate --path=database/migrations/2026_11_26_220914_create_weekly_documentations_table.php
php artisan migrate --path=database/migrations/2026_11_26_220915_create_weekly_documentation_photos_table.php
php artisan migrate --path=database/migrations/2026_11_27_004721_create_laporan_pengawasans_table.php
php artisan migrate --path=database/migrations/2026_11_29_120000_add_advanced_reporting_fields.php
```

Urutan tersebut hanya rekomendasi untuk database testing/staging setelah status migration aktual diperiksa; jangan menjalankannya terhadap database produksi tanpa backup dan approval.

## Verifikasi

- PHP lint seluruh controller/model/policy/migration yang diubah: berhasil.
- `php artisan view:cache`: berhasil.
- Route documentation, photo view/download, report CRUD, dan report photo view: berhasil terdaftar.
- `npm run build`: berhasil.
- `git diff --check`: berhasil.
- PHPUnit belum dapat berjalan; runner melaporkan bootstrap `vendor/autoload.php` tidak dapat dibuka walaupun file terdeteksi dari shell. Tidak ada test yang diklaim lulus.
- Tidak ada SQL INSERT/UPDATE/DELETE, migration, migrate:fresh, rollback, reset, db:wipe, branch switch, commit, atau push.

## Keterbatasan

- Karena tabel dokumentasi dan laporan belum ada pada database aktual, fungsi CRUD baru aktif penuh setelah migration source dijalankan pada database yang benar.
- Uploader photo hanya tampil bila migration `uploaded_by` sudah diterapkan.
- Export PDF native belum ditambahkan; detail laporan memiliki print-friendly browser output.
- Schema project aktual belum memiliki `project_type`; laporan pengawasan memakai scope assignment dan tidak mengarang klasifikasi proyek.

## Status

**Source implementation READY untuk review/demo setelah schema migration diterapkan pada testing/staging.**

**Database aktual NOT TOUCHED dan belum READY untuk menjalankan fitur CRUD dokumentasi/laporan sampai migration dependency dijalankan secara terkontrol.**

Current Git state masih memiliki banyak perubahan lokal existing dan untracked report/migration files. Tidak ada perubahan yang di-reset, commit, atau push.

## Finalisasi lanjutan

Implementasi lanjutan menambahkan lightbox preview, pagination galeri, multi-upload dokumentasi, filter pencarian/minggu/tanggal, download private, filter laporan berdasarkan teks dan rentang periode, serta checklist laporan dengan status dan catatan yang disimpan sebagai JSON. Akses route detail juga diubah menjadi schema-guarded lookup agar route binding tidak melakukan query prematur ketika tabel belum tersedia.

Verifikasi lanjutan: PHP lint, Blade cache, route listing, dan `git diff --check` berhasil; `npm run build` berhasil. PHPUnit tetap gagal sebelum test dimulai karena runner melaporkan bootstrap `vendor/autoload.php` tidak dapat dibuka.

## Unified Foto Dokumentasi workspace

Foto Dokumentasi kini memakai satu dataset dan satu layout untuk semua user authenticated. Role, uploader, dan project assignment tidak lagi digunakan untuk mengisolasi gallery atau menghalangi edit/download/delete pada modul ini. Scope keamanan yang tersisa adalah authentication dan private storage; modul lain tidak diubah.

Metadata foto non-mandatory dapat diedit lintas workspace: caption, tanggal dokumentasi, periode/minggu, asosiasi project melalui weekly documentation, dan file pengganti. Preview lightbox, upload multi-file, pagination, filter, download, dan delete confirmation tetap memakai endpoint authenticated.

Verifikasi unified workspace: tidak ada lagi conditional role/assignment pada dua controller Foto Dokumentasi; PHP lint, Blade cache, route listing, `git diff --check`, dan frontend build berhasil. Pengujian matrix role belum dapat dieksekusi karena PHPUnit runner gagal membuka bootstrap `vendor/autoload.php` sebelum test dimulai.
