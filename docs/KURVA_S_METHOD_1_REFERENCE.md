# Kurva S Metode 1: Referensi Workbook dan Pemetaan Rumus

## Sumber dan batas audit

Referensi utama yang diperiksa langsung adalah `docs/reference/Contoh Rumus Progress Excel(1).xlsx`. File ini memiliki SHA-256 yang sama dengan lampiran `F:\Contoh Rumus Progress Excel.xlsx`. Workbook memiliki 33 sheet: `DATE`, `KURVA FISIK`, `VOL PROGRES`, `KURVA S`, sheet bernama `1`–`19`, `COPY`, dan sheet rincian pekerjaan/lokasi (`KLS 123`, `KLS 4`, `R.TU`, `R.GURU.`, `PERPUS.`, `T.PRIA.`, `T.WANITA`, `C6-5Rg`, `DRAIN`).

Identitas dan volume proyek pada workbook merupakan data contoh. Data tersebut tidak dimasukkan ke ARCManagement dan bukan nilai awal untuk data produksi.

## Pemetaan sheet dan logika workbook

| Sheet | Peran | Struktur/rumus yang dipakai sebagai acuan |
|---|---|---|
| `DATE` | Daftar nomor minggu dan rentang tanggal | Minggu pertama dimulai pada tanggal proyek dan berakhir di hari Minggu pertama; contoh workbook memperlihatkan 4–6 September, lalu minggu berikutnya 7–13 September. Minggu selanjutnya berjalan Senin–Minggu sampai tanggal akhir proyek. Kolom tanggal akhir minggu memakai pola `tanggal_mulai + 6`, dan awal minggu berikutnya memakai `awal_minggu_lalu + 7`. |
| `KURVA FISIK` | Rekap jadwal dan bobot kemajuan fisik | Nama pekerjaan dan subtotal disusun bertingkat. Biaya per pekerjaan berada pada kolom total biaya; bobot dihitung terhadap total biaya, misalnya `AA19=P19/$P$31*100`. Distribusi rencana mingguan ditampilkan per minggu; baris kumulatif menjumlahkan minggu sebelumnya, misalnya `AB33=AB32+AA33`. Baris realisasi mingguan menjumlahkan pekerjaan, misalnya `AB34=SUM(AB18:AB30)`, lalu akumulasi memakai `AB35=AA35+AB34`. |
| `VOL PROGRES` | Perantara nilai volume dan bobot realisasi | Berisi biaya/bobot per uraian, distribusi M1…M19, kelompok periode, dan subtotal. Contoh subtotal mingguan memakai `SUM`, misalnya `AC19=SUM(K19:Z19)` dan `AW19=SUM(AF19:AU19)`. Nilai antar sheet rincian dinormalisasi terhadap volume/biaya pekerjaan. |
| `KURVA S` | Rekap biaya, progres, volume, dan kurva | Biaya/bobot dipasangkan dengan uraian pekerjaan dan minggu. Contoh `AC20=SUM(J20:Z20)` merangkum progres pekerjaan, `AD20=AC20/I20` menghasilkan rasio terhadap volume, dan `AX20=SUM(AG20:AV20)` menjumlahkan distribusi minggu. |
| Sheet `1`–`19`, `COPY`, dan sheet nama lokasi/ruang | Rincian dasar per pekerjaan/lokasi | Menyediakan rincian volume, harga/biaya, realisasi, dan rentang minggu yang dirujuk sheet rekap. Relasi silang antar sheet menjadi sumber nilai rekap, bukan satu persentase total proyek yang diinput manual. |

### Catatan kualitas formula workbook

Audit XML workbook menemukan formula dan cached value `#REF!`/`#N/A` di beberapa rentang serta tautan lintas sheet yang tidak lagi dapat diselesaikan. Formula tersebut tidak disalin sebagai formula aplikasi. Yang diadopsi adalah struktur per uraian, pembobotan biaya, distribusi mingguan, subtotal/total, dan pola akumulasi yang dapat diverifikasi. Cached value workbook juga tidak dipakai sebagai oracle pengujian aplikasi.

## Pemetaan ke ARCManagement

Sumber data aplikasi adalah item RAB berdaun pada `rab_items` dan satu rekaman per item per minggu pada `kurva_s_weekly_entries`. Kunci unik database `(rab_item_id, week_number)` mencegah item yang sama dihitung dua kali pada minggu yang sama. Kategori dan kelompok hanya menjadi baris subtotal; progres dihitung dari uraian berdaun agar subtotal tidak dijumlahkan lagi bersama rinciannya.

Untuk item `i` dan minggu `w`:

```text
biaya_total = Σ biaya_i untuk semua item berdaun
bobot_i (%) = biaya_i / biaya_total × 100
rencana_proyek_w (%) = Σ (bobot_i × rencana_item_i,w) / 100
realisasi_proyek_w (%) = Σ (bobot_i × realisasi_item_i,w) / 100
rencana_kumulatif_w = Σ rencana_proyek_k sampai minggu w
realisasi_kumulatif_w = Σ realisasi_proyek_k sampai minggu w
deviasi_w = realisasi_kumulatif_w − rencana_kumulatif_w
progres_berbobot_i (%) = bobot_i × min(100, Σ realisasi_item_i,w) / 100
volume_tercapai_i = volume_i × min(100, Σ realisasi_item_i,w) / 100
```

Server memvalidasi setiap input 0–100, mewajibkan biaya positif pada setiap uraian berdaun sebelum menerima progres berbobot, dan menolak pembaruan yang membuat jumlah rencana atau realisasi kumulatif item melewati 100%. Pengubahan minggu terdahulu langsung memengaruhi akumulasi semua minggu berikutnya karena hasil dihitung kembali dari rekaman mingguan yang sama. Grafik, tabel web, dan export memakai hasil `KurvaSService` yang sama.

Rentang minggu mengikuti kalender workbook: minggu pertama adalah tanggal mulai proyek sampai Minggu pertama (dipotong tanggal selesai jika lebih awal), lalu periode Senin–Minggu. Jumlah periode berhenti pada tanggal selesai proyek; jika tanggal selesai kosong, batas periode mengikuti hari ini.

## Struktur output dan formula export

Export XLSX membentuk sheet `Kurva S` berisi identitas proyek, baris kelompok/kategori/item, biaya, bobot, volume, pasangan input Rencana/Realisasi per minggu, bobot progres, volume progres, keterangan, dan total. Formula Excel tetap hidup dan dapat diedit:

- Bobot item: `=IFERROR(C16/C18*100,0)`.
- Total rencana mingguan: `SUMPRODUCT` biaya item × rencana item ÷ total biaya.
- Total realisasi mingguan: rumus `SUMPRODUCT` yang sama untuk kolom realisasi.
- Bobot progres item: bobot item × akumulasi realisasi item, dibatasi maksimum 100% untuk item.
- Sheet `Ringkasan Kurva S` merujuk total rencana/realisasi tiap minggu dan menghitung deviasi; grafik menggunakan referensi sel ini.

Export PDF menggunakan orientasi A3 landscape. Tabel dipecah menjadi enam minggu per halaman agar kolom mingguan tetap terbaca saat dicetak, dengan identitas proyek, grafik, rincian pekerjaan, subtotal, dan total.

## Pengujian simulasi

Perhitungan diuji melalui feature test dengan database test terisolasi dan data proyek/RAB buatan test; data workbook maupun database proyek aktif tidak dipakai. Cakupan meliputi bobot silang biaya, input per item, perubahan minggu sebelumnya, validasi akumulasi maksimal 100%, pola tanggal minggu parsial, rumus XLSX yang dapat dibuka kembali, dan PDF yang dihasilkan.
