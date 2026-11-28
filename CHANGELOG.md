# Changelog

Semua perubahan penting pada MBS Booking dicatat di sini. Format mengikuti [Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan penomoran versi mengikuti [Semantic Versioning](https://semver.org/lang/id/). Setiap entri diberi jenis pemeliharaan menurut ISO/IEC 14764 — **[K]** korektif, **[A]** adaptif, **[Pf]** perfektif, **[Pv]** preventif — dan dirujuk ke ID defect/kebutuhan. Analisis lengkapnya ada di [docs/PEMELIHARAAN.md](docs/PEMELIHARAAN.md).

## [Unreleased] — target 3.0.0 (28 November 2026)

Versi mayor karena aturan keputusan SAW berubah: hasil prioritas untuk data yang sama bisa berbeda dari versi 2.x.

### Fixed
- **[K] D-01** Kriteria Lead Time (C3) kini bertipe benefit; sebelumnya pengaju paling awal justru kalah.
- **[K] D-02** Keputusan konflik hanya untuk tiket baru: tiket lama yang tidak saling bentrok tidak lagi ikut ditolak.
- **[K] D-03** Deteksi konflik dan statistik "hari ini" kini berjalan di SQLite (`whereDate`).
- **[K] D-05** Tiket berstatus rejected/canceled tidak bisa dibatalkan lagi oleh Admin; alasan asli tidak tertimpa.
- **[K] D-07** Penanggung jawab siswa wajib akun aktif berperan Guru.
- **[K] D-08** Pengajuan untuk hari ini dengan jam mulai yang sudah lewat ditolak.
- **[K] D-09** Zona waktu aplikasi Asia/Jakarta (sebelumnya UTC).
- **[K] D-10** Halaman bertabel tidak lagi melebar di layar HP 390 px.
- **[K] D-12** Input berisi *null byte* tidak lagi memicu HTTP 500; request ditolak dengan HTTP 400 (temuan OWASP ZAP).
- **[K] D-13** Kalender memuat berkas locale Indonesia dari paket yang benar (`@fullcalendar/core`); sebelumnya URL locale menghasilkan 404.

### Added
- **[Pf]** Notifikasi in-app + email saat tiket tergeser SAW/Hak Veto atau dibatalkan pihak lain (D-04).
- **[Pf]** Manajemen pengguna oleh Admin, ganti password sendiri, pengaturan bobot SAW, ekspor laporan CSV.
- **[Pf]** Jejak audit (`activity_logs`) dan halaman Jejak Audit untuk Admin: login berhasil/gagal, keputusan tiket, perubahan aset, pengguna, dan bobot SAW (FR-74).
- **[A]** Hapus data pribadi pengguna (anonimisasi) untuk hak penghapusan data menurut UU No. 27/2022 tentang Pelindungan Data Pribadi (FR-76).
- **[Pv]** Soft delete untuk aset dan pengguna sehingga riwayat tiket tidak hilang (D-06).
- **[Pv]** Pengujian otomatis berlapis: 108 test PHPUnit (61 unit + 47 feature, termasuk data-driven dari CSV, BVA lead time, dan pairwise SAW), 45 butir black-box Playwright dengan Page Object Model di Chromium/Firefox/WebKit, koleksi Postman/Newman (188 assertion), skenario JMeter dan pemindaian OWASP ZAP.
- **[Pv]** Pipeline CI GitHub Actions: audit dependensi, PHPStan, PHPUnit + coverage, Newman, Playwright.
- **[Pv]** Analisis statis PHPStan/Larastan level 6 tanpa baseline.
- Dokumentasi: PRD, SRS, laporan pengujian, strategi pengujian, dokumen pemeliharaan, kontrol keamanan, kerangka artikel ilmiah (AIMRaD).

### Changed
- **[Pv]** Seluruh pembuatan/pembatalan tiket melalui `BookingService` dalam satu transaksi dengan kunci baris aset (mencegah pengajuan bersamaan sama-sama approved).
- **[Pv]** Skor SAW seri dimenangkan tiket yang diajukan lebih dulu.
- **[Pv]** `StorePeminjamanRequest::withValidator` dipecah menjadi tiga aturan (V(G) 11 → maks. 5).
- **[A]** `.env.example` disesuaikan (MySQL, locale `id`, `APP_TIMEZONE`, `SEED_USER_PASSWORD`).

### Security
- **[K] D-14** Header keamanan HTTP lewat middleware `SecurityHeaders`: Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy (temuan OWASP ZAP). Setelah retest ZAP, middleware dipasang global agar halaman 404/419 ikut terlindungi, header `X-Powered-By` dihapus, dan `public/.htaccess` menambahkan `nosniff` untuk berkas statis di Apache.
- Subresource Integrity (`integrity` + `crossorigin`) untuk skrip FullCalendar dari CDN.
- Middleware `RejectNullBytes` menolak input berisi null byte.
- Password akun hasil seeder diambil dari `SEED_USER_PASSWORD`; seeder menolak jalan di production tanpa nilai ini.
- **[K]** Dependensi diperbarui dalam rentang versi yang sama untuk menutup 59 advisory (1 critical) pada 12 paket: antara lain `laravel/framework` 12.58.0 → 12.74.0, `guzzlehttp/guzzle` 7.10.0 → 7.17.0, `league/commonmark` 2.8.2 → 2.10.10, `symfony/http-foundation` 7.4.8 → 7.4.25. Platform Composer dikunci ke PHP 8.2 agar tetap kompatibel. `composer audit` dan `npm audit` kini 0 temuan.

## [2.2.0] — 2026-06-05
Versi terakhir sebelum siklus pemeliharaan ini (commit `aec3c35`): SAW tiga kriteria, Hak Veto, peminjaman siswa, dashboard dan kalender per peran, pembatalan tiket.
