# Laporan Sesi Exploratory Testing — MBS Booking

> Pendekatan: exploratory testing berbasis charter (Crispin & Gregory, materi P2) · alat bantu: Playwright (tangkapan layar, pengukuran DOM)

Sesi eksplorasi menemukan dua masalah yang tidak tertangkap test berskrip: halaman melebar di layar HP (D-10) dan *flaky test* akibat aset CDN. Keduanya sudah ditindaklanjuti.

## Sesi EXP-01 — Tampilan halaman baru di desktop dan HP

| Komponen | Isi |
|---|---|
| Charter | Jelajahi halaman Pengguna, Pengaturan SAW, Notifikasi, Ganti Password, dan Peminjaman sebagai Admin dan Staf, **untuk menemukan** masalah tata letak, pesan, dan alur, **dengan** layar 1440 × 900 dan 390 × 844 piksel |
| Tanggal / durasi | 28 November 2026, ± 45 menit |
| Data | Basis data SQLite bersih + seeder; tiket dibuat lewat alur Staf → Guru (bentrok) |
| Area yang dijelajahi | Alur tiket tergeser + notifikasi; validasi bobot SAW (total live); ekspor CSV; tabel di layar sempit |

**Temuan**

| No | Pengamatan | Tindak lanjut |
|---|---|---|
| 1 | Halaman Aset, Peminjaman, dan Pengguna melebar 700–820 px di layar 390 px sehingga seluruh halaman bisa digeser ke samping. Penyebab: kolom konten flex tanpa `min-w-0`. Masalah ini sudah ada sebelum siklus pemeliharaan. | Dicatat sebagai **D-10**, diperbaiki di kedua layout, diverifikasi 14 halaman pas 390 px; dijadikan butir uji otomatis **TC-13-01**. |
| 2 | Total bobot SAW berubah warna merah/hijau secara langsung; pesan penolakan menyebut total aktual ("saat ini 1,50"). | Sesuai harapan; dijadikan **TC-10-01**. |
| 3 | Notifikasi menampilkan alasan penolakan lengkap dengan skor SAW. | Sesuai harapan; dijadikan **TC-07-01/02**. |
| 4 | Pesan browser untuk form login kosong muncul dalam bahasa Inggris ("Please fill out this field.") karena berasal dari validasi HTML bawaan browser. | Diterima (bergantung bahasa browser); tidak dianggap defect. |

## Sesi EXP-02 — Kompatibilitas browser

| Komponen | Isi |
|---|---|
| Charter | Jalankan alur kritis di **Firefox dan WebKit** **untuk menemukan** perbedaan perilaku dibanding Chromium |
| Tanggal | 28 November 2026 |

**Temuan**

| No | Pengamatan | Diagnosis | Tindak lanjut |
|---|---|---|---|
| 1 | TC-13-01 gagal di Firefox: *timeout* menunggu `networkidle` pada dashboard. Tidak dapat direproduksi saat dijalankan terpisah (dashboard idle dalam 6,4 detik). | **False positive / flaky**: skrip menunggu jaringan tenang tanpa batas, sedangkan dashboard memuat FullCalendar dari CDN. Bukan bug aplikasi. | Page Object `BasePage.settle()` menunggu event `load` lalu `networkidle` maksimum 10 detik. Ketergantungan CDN dicatat sebagai **TD-02**. |
| 2 | Beberapa butir gagal *timeout* saat uji E2E berjalan bersamaan dengan uji beban JMeter dan PHPUnit + Xdebug di mesin yang sama. | **Kegagalan lingkungan**: server PHP bawaan bersifat single-process dan CPU penuh. | Eksekusi ulang setelah uji beban selesai; aturan: E2E tidak dijalankan paralel dengan uji beban. |
