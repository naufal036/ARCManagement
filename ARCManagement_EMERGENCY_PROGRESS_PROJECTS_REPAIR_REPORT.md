# ARCManagement — Emergency Progress, Projects, dan `drive_url` Repair

## Status

Perbaikan dilakukan pada source code saja. Tidak ada migration, SQL write, reset, delete data, branch operation, atau perubahan koneksi database aktual.

## 1. Kurva S Progress

### Penyebab

Controller sebelumnya mengembalikan `planned` berisi `null` dan label baseline belum tersedia. Akibatnya ketika laporan progress ada, Chart.js hanya menerima garis realisasi tanpa baseline yang dapat divisualisasikan; ketika data chart kosong, Blade menampilkan empty state.

### Perbaikan

- Baseline estimasi linear dihitung hanya jika `tanggal_mulai` dan `tanggal_selesai` tersedia serta valid.
- Baseline memiliki titik awal 0%, titik akhir 100%, bucket mingguan konsisten, dan nilai dibatasi 0–100%.
- Label menjelaskan bahwa baseline adalah `Estimasi Linear`, bukan baseline kontrak resmi.
- Tanggal selesai yang lebih awal dari tanggal mulai tidak dipaksakan menjadi chart valid.
- Realisasi mengambil `progress_proyek.tanggal_laporan` dan `persentase_progress` melalui relasi proyek yang dipilih.
- Laporan diurutkan tanggal, dikelompokkan per minggu, diperlakukan sebagai persentase kumulatif sesuai nama/semantik field yang tersedia, dibatasi 0–100%, dan nilai terakhir dibawa ke bucket berikutnya.
- Saat belum ada laporan, garis realisasi tetap 0% di atas baseline; tidak ada progress aktual palsu.
- KPI menampilkan progress aktual, progress rencana, deviasi `aktual - rencana`, minggu berjalan, dan jumlah laporan yang belum masuk bila jadwal valid.
- Chart.js tetap interaktif: line chart, legend, tooltip, grid, sumbu 0–100%, marker minggu berjalan, dan responsive container.
- `project_id` hanya dipilih dari proyek yang lolos `accessibleProjects()`, sehingga URL tidak dapat membuka proyek di luar scope user.

File utama: `app/Http/Controllers/ProgressProyekController.php` dan `resources/views/progress-proyek/index.blade.php`.

## 2. Perbaikan `drive_url`

### Penyebab

`ProgressProyekController` selalu memvalidasi dan memasukkan `drive_url`, sementara schema aktual `progress_proyek` yang telah diperiksa belum memiliki kolom tersebut. Migration source `2026_11_27_025243_add_drive_url_to_progress_proyek_table.php` tersedia tetapi belum dijalankan.

### Perbaikan

- Validasi `drive_url` hanya ditambahkan ketika `Schema::hasColumn('progress_proyek', 'drive_url')` bernilai benar.
- Data optional tidak dikirim ke `ProgressProyek::create()` atau `update()` ketika kolom tidak tersedia.
- Form create/edit menampilkan status schema secara eksplisit.
- Detail progress tidak mengakses link sebagai data tersedia bila kolom belum ada.
- User mendapat peringatan bahwa link belum disimpan, bukan kehilangan data secara diam-diam.
- Fitur tetap aktif otomatis setelah migration source dijalankan pada database yang tepat.

File utama: `app/Http/Controllers/ProgressProyekController.php`, view progress create/edit/show, dan model tetap kompatibel dengan kolom future `drive_url`.

## 3. Projects

- Halaman list yang sudah menggunakan design ARC dipertahankan dan diperkuat dengan search, filter client, jenis pekerjaan, status, pagination, client, progress, tanggal, dan cover.
- Statistik klasifikasi tidak lagi menganggap `status = Perencanaan` sebagai `project_type = Perencanaan` ketika kolom `project_type` belum ada. Nilai klasifikasi ditampilkan 0 dengan penjelasan schema.
- `ProyekController` kini hanya memvalidasi dan mengirim field tambahan (`anggaran`, lokasi, kontrak, `drive_url`, dan field terkait) bila kolomnya tersedia.
- INSERT/UPDATE proyek tidak lagi gagal karena field optional dari branch fitur belum ada pada schema aktual.
- Field yang dikirim user tetapi belum didukung schema dilaporkan melalui flash warning setelah proses tersimpan.
- Project detail tetap menghubungkan dokumen, progress, kontrak, tim, checklist, dan navigasi terkait menggunakan relasi yang ada.
- Permission project tetap memakai policy dan scope user yang sudah ada.

File utama: `app/Http/Controllers/ProyekController.php` dan view `resources/views/proyek/*`.

## 4. Migration source yang diperlukan

Migration berikut sudah tersedia sebagai source dan tidak dijalankan pada sesi ini:

- `database/migrations/2026_11_27_025243_add_drive_url_to_progress_proyek_table.php`
- `database/migrations/2026_11_26_220921_add_arc_project_fields_to_proyek_table.php`

Migration tersebut perlu ditinjau dan dijalankan hanya pada database testing/staging yang benar setelah backup, validasi dependency, dan persetujuan. Database aktual tidak disentuh.

## 5. Verifikasi

- PHP lint controller/model yang diubah: berhasil.
- `php artisan view:cache`: berhasil.
- Route progress dan proyek: berhasil terdaftar.
- `npm run build`: berhasil; Chart.js masuk ke asset production.
- `git diff --check`: berhasil.
- Test `tests/Feature/ProgressReportingTest.php` tidak dapat berjalan karena runner PHPUnit melaporkan bootstrap `vendor/autoload.php` tidak dapat dibuka, walaupun file terlihat ada dari shell. Tidak ada koneksi MySQL aktual yang digunakan oleh test tersebut.
- Tidak ada migration atau operasi write ke database aktual.

## Status siap demo

**READY untuk demo source/UI Progress Reporting, Kurva S, dan Projects.**

**READY dengan keterbatasan schema untuk `drive_url`:** progress tetap dapat disimpan tanpa link, dan link aktif setelah kolom migration tersedia.
