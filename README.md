# **👥 Anggota Kelompok dan Pembagian Tugas**

Berikut adalah daftar anggota kelompok beserta fokus bagian yang dikerjakan:

| Nama Anggota                | NIM       | Bagian / Fokus Tugas                                               |
| --------------------------- | --------- | ------------------------------------------------------------------ |
| **Hadziq Naufal Sinaga**    | 251402095 | Bagian Autentikasi, Manajemen Pengguna, Hak Akses & Template Dasar |
| **Aulia Syahfira**          | 251402104 | Bagian Manajemen, Verifikasi & Arsip Dokumen                       |
| **Ainuha Suraiya**          | 251402122 | Bagian Perencanaan, Progres, Kurva S & Pelaporan                   |
| **Aliyah Briek Salem**      | 251402010 | Bagian Kontrak, Adendum & Penugasan Tim                            |
| **Muhammad Kevin Ramadhan** | 251402013 | Bagian Master Data & Registrasi Proyek                             |

# **📝 Deskripsi Tugas**

### **1. Bagian Autentikasi, Manajemen Pengguna, Hak Akses & Template Dasar**

Mengatur sistem Login, pengelolaan pengguna, pembagian hak akses berdasarkan lima role (Admin, Direktur, Manager, Staff Teknis, dan Pengawas Lapangan), pencatatan riwayat aktivitas pengguna, serta pengembangan template layout utama yang digunakan oleh seluruh modul aplikasi, meliputi navbar, sidebar, footer, dan tampilan dashboard.

\* **Tabel yang dibuat:** `users`, `roles`, `system_configs`, dan `activity_logs`.

### **2. Bagian Master Data & Registrasi Proyek**

Membuat CRUD (tambah, lihat, edit, hapus) untuk data Klien, Jenis Pekerjaan, dan Data Induk Proyek. Termasuk merancang form registrasi proyek baru, mengelola informasi proyek seperti nama, kode, lokasi, tahun, nilai kontrak, dan waktu pengerjaan, serta menampilkan daftar dan detail proyek.

\* **Tabel yang dibuat:** `klien`, `jenis_pekerjaan`, dan `proyek`.

### **3. Bagian Kontrak, Adendum & Penugasan Tim**

Membangun fitur pengelolaan data Kontrak dan Adendum sebagai pencatatan perubahan nilai maupun waktu pelaksanaan kontrak. Selain itu, mengembangkan halaman penugasan anggota tim ke proyek tertentu, mengatur tanggung jawab pekerjaan, serta mengelola tugas dan tenggat waktu setiap anggota tim.

\* **Tabel yang dibuat:** `kontrak`, `adendum_kontrak`, `penugasan_proyek`, dan `tugas_proyek`.

### **4. Bagian Manajemen, Verifikasi & Arsip Dokumen**

Berfokus pada pengelolaan dokumen proyek melalui sistem Document Management System (DMS). Mengembangkan fitur upload, download, preview, pencarian, pengelompokan kategori dokumen, pencatatan Nomor Dokumen, pengelolaan versi atau revisi file, serta status verifikasi dokumen. File disimpan menggunakan private storage untuk menjaga keamanan dan membatasi akses berdasarkan otorisasi pengguna.

\* **Tabel yang dibuat:** `kategori_dokumen`, `dokumen_proyek`, dan `versi_dokumen`.

### **5. Bagian Perencanaan, Progres, Kurva S & Pelaporan**

Membangun fitur perencanaan pekerjaan proyek melalui Rencana Anggaran Biaya (RAB), pengelolaan uraian pekerjaan, serta pencatatan progres setiap uraian pekerjaan berdasarkan periode mingguan. Sistem menghitung bobot pekerjaan, akumulasi progres rencana dan realisasi, serta deviasi yang kemudian divisualisasikan melalui Kurva S. Selain itu, mengembangkan fitur pelaporan progres dan integrasi data dengan laporan pengawasan serta dokumentasi proyek.

\* **Tabel yang dibuat:** `progress_proyek`, tabel RAB dan uraian pekerjaan sesuai struktur database, serta `laporan_pengawasan`.

# **Prosedur Backup dan Restore Dokumen**

Backup dilakukan secara manual oleh operator yang berwenang untuk menjaga keamanan dan ketersediaan data ARCManagement. Proses backup mencakup database MySQL dan file dokumen yang tersimpan pada private storage. Aplikasi belum menjalankan backup otomatis. File backup disimpan pada media terpisah dari web root serta dilindungi dengan enkripsi dan pembatasan akses. Jangan menyimpan kata sandi database di command history atau repository.

## **Backup**

1. Hentikan sementara aktivitas upload dan perubahan dokumen agar snapshot database dan file privat tetap konsisten.
2. Dari PowerShell di root project, siapkan direktori penyimpanan backup dan timestamp:
   ```
   $backupDirectory = 'E:\ARCManagement-backups'
   $timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'
   New-Item -ItemType Directory -Force -Path $backupDirectory
   ```
3. Jalankan backup database menggunakan konfigurasi database ARCManagement:
   ```
   mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 --host=127.0.0.1 --port=3306 --user=DB_USERNAME --password --result-file="$backupDirectory\database-$timestamp.sql" DB_DATABASE

   if ($LASTEXITCODE -ne 0) { throw 'Backup database gagal.' }

   Compress-Archive -Path 'storage\app\private' -DestinationPath "$backupDirectory\document-files-$timestamp.zip"
   ```
4. Pastikan file backup database dan arsip dokumen berhasil dibuat, tidak kosong, serta memiliki timestamp yang sama. Setelah proses selesai, simpan kedua file pada media penyimpanan terpisah.

`--single-transaction` memberikan snapshot konsisten untuk tabel InnoDB, sedangkan `--routines` dan `--triggers` menyertakan stored procedure, stored function, dan trigger yang terdapat pada database.

## **Restore**

1. Pulihkan terlebih dahulu ke database dan direktori staging yang terpisah. Jangan langsung menimpa database aktif atau folder penyimpanan dokumen produksi.
2. Buat database staging dengan charset dan collation yang sama, kemudian impor file backup:
   ```
   mysql --host=127.0.0.1 --port=3306 --user=DB_USERNAME --password --database=ARCManagement_restore < "E:\ARCManagement-backups\database-TIMESTAMP.sql"
   ```
3. Ekstrak arsip dokumen ke direktori staging:
   ```
   Expand-Archive -LiteralPath 'E:\ARCManagement-backups\document-files-TIMESTAMP.zip' -DestinationPath 'E:\ARCManagement-restore-staging'
   ```
4. Lakukan verifikasi terhadap struktur database, status migration, jumlah data dokumen dan versi, keberadaan file, serta kesesuaian checksum SHA-256.
5. Setelah hasil pemulihan dinyatakan valid, proses cutover ke lingkungan produksi dapat dilakukan dengan menghentikan sementara aktivitas perubahan data, membuat backup terbaru, dan memperoleh persetujuan operator yang berwenang.

Pertahankan backup sebelumnya sampai proses pemulihan berhasil dikonfirmasi untuk memastikan ketersediaan salinan data apabila terjadi kegagalan pemulihan.

# **Retensi Activity Log**

Activity Log digunakan untuk mencatat riwayat aktivitas pengguna selama menggunakan ARCManagement. Pencatatan ini membantu administrator melakukan pemantauan terhadap aktivitas sistem, termasuk perubahan data dan aktivitas pengguna sesuai mekanisme audit yang diterapkan.

Retensi Activity Log ditetapkan selama tujuh hari. Data aktivitas yang lebih tua dari tujuh hari dibersihkan secara berkala melalui perintah `activity-logs:prune`. Pembersihan hanya dilakukan terhadap baris pada tabel `activity_logs`, sedangkan data dengan usia tepat tujuh hari tetap dipertahankan.

Untuk menjalankan proses pembersihan secara manual, gunakan perintah berikut:

```
php artisan activity-logs:prune
```

Pada server produksi, Laravel Scheduler dapat dijalankan setiap menit melalui cron:

```
* * * * * cd /path/to/ARCManagement && php artisan schedule:run >> /dev/null 2>&1
```

Untuk lingkungan pengembangan lokal, scheduler dapat dijalankan menggunakan:

```
php artisan schedule:work
```

Melalui mekanisme tersebut, proses pembersihan Activity Log dapat dijalankan secara terjadwal untuk mengurangi penumpukan data aktivitas dan menjaga efisiensi penyimpanan database.

*Catatan: Perintah `activity-logs:prune` dan jadwal Scheduler perlu dipastikan sudah tersedia dan aktif pada source code serta server ARCManagement sebelum dinyatakan sebagai fitur yang telah berjalan.*
