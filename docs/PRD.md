# PRD — MBS Booking (Sistem Pendukung Keputusan Peminjaman Fasilitas)

> Product Requirements Document · diperbarui 28 November 2026 · pasangan dokumen: [SRS.md](SRS.md)

## Ringkasan

MBS Booking adalah Sistem Pendukung Keputusan (SPK) peminjaman fasilitas sekolah MBS A.R. Fachruddin yang menyelesaikan bentrok jadwal secara otomatis dengan algoritma Simple Additive Weighting (SAW) dan Hak Veto untuk Kepala Sekolah/Admin. Dokumen ini disusun dari analisis kode sumber (basis: commit `aec3c35`) dan diperbarui setelah perbaikan 28 November 2026. PRD menjelaskan *apa* dan *mengapa*; SRS menjelaskan *bagaimana* sistem harus berperilaku.

| Aspek | Temuan dari kode |
| --- | --- |
| Jenis aplikasi | Web monolit server-rendered (Blade), multi-role; saat ini dipakai lokal |
| Backend | PHP 8.2+, Laravel 12 |
| Frontend | Blade + Tailwind CSS v4 (Vite 7), FullCalendar 6.1.10 via CDN |
| Database | MySQL/MariaDB (default `.env.example`); SQLite untuk test |
| Entitas inti | `users`, `assets`, `peminjamans`, `settings`, `notifications` |
| Modul | Autentikasi, Dashboard, Aset, Peminjaman, Mesin SAW + Hak Veto, Notifikasi, Pengguna, Pengaturan SAW, Laporan, Profil |
| Peran | Admin, Kepsek, Guru, Staf |
| Ukuran kode | 10 controller, 4 model, 2 service (`BookingService`, `SawCalculatorService`), 1 notifikasi, 24 view Blade |
| Pengujian | 108 test PHPUnit (61 unit + 47 feature) lulus; 45 butir E2E Playwright lulus di Chromium, Firefox, WebKit; 43 request Newman; uji kinerja JMeter dan keamanan OWASP ZAP |
| Riwayat | 8 commit, 9 Mei – 5 Jun 2026; perbaikan 28 Nov 2026 |

Status per 28 November 2026: 13 dari 14 temuan teknis sudah diperbaiki, termasuk dua temuan utama (C3 Lead Time yang terbalik dan set konflik yang terlalu luas). Fitur notifikasi, manajemen pengguna, ganti password, pengaturan bobot SAW, dan ekspor laporan sudah tersedia. Sisa pekerjaan ada di [SRS bagian 10](SRS.md#10-temuan-teknis-gap--rekomendasi).

## 1. Latar Belakang, Masalah & Tujuan

Sekolah memiliki fasilitas bersama (aula, lab, ruang rapat, lapangan) dan alat (proyektor, sound system, kamera) yang dipakai lintas guru, staf, pimpinan, dan siswa. Tanpa sistem, peminjaman dicatat manual sehingga jadwal sering bertumpuk dan penentuan siapa yang didahulukan bersifat subjektif.

### 1.1 Pernyataan Masalah

- **Bentrok jadwal**: dua pihak memesan fasilitas yang sama pada jam yang beririsan tanpa ada yang tahu sebelumnya.
- **Keputusan subjektif**: prioritas ditentukan berdasarkan siapa yang dikenal atau siapa yang datang duluan ke TU, sehingga memicu konflik antarpegawai.
- **Tidak ada jejak**: tidak ada riwayat siapa memakai apa, kapan, dan mengapa sebuah permintaan ditolak.
- **Siswa tanpa penanggung jawab**: peminjaman oleh siswa tidak terhubung ke guru yang bertanggung jawab, dan ada alat yang seharusnya tidak dipinjam siswa.

### 1.2 Tujuan Produk

1. Menyediakan satu tempat untuk mengajukan, menyetujui, dan memantau peminjaman fasilitas.
2. Menyelesaikan konflik jadwal **otomatis, objektif, dan transparan** dengan SAW berbasis 3 kriteria: Jabatan, Urgensi, Lead Time.
3. Menjamin agenda pimpinan (Kepsek/Admin) selalu mendapat fasilitas melalui Hak Veto.
4. Mengendalikan peminjaman siswa melalui guru penanggung jawab dan daftar aset terlarang untuk siswa.
5. Menyimpan riwayat dan alasan setiap keputusan (skor SAW, alasan tolak/batal).

### 1.3 Metrik Keberhasilan

Target berikut adalah usulan; belum ada baseline terukur di repositori.

| Metrik | Target usulan | Cara ukur |
| --- | --- | --- |
| Bentrok jadwal yang lolos (dua booking approved beririsan) | 0 | Query overlap pada status `approved` |
| Waktu dari pengajuan sampai keputusan | < 2 detik (keputusan sinkron) | Log aplikasi |
| Pengajuan yang ditolak dengan alasan tercatat | 100% | `cancel_reason` terisi untuk status rejected/canceled |
| Adopsi | ≥ 80% guru/staf aktif memakai sistem dalam 1 semester | Jumlah user unik yang mengajukan |
| Keluhan prioritas tidak adil | Turun dibanding proses manual | Survei TU / pimpinan |

## 2. Persona & Peran Pengguna

Sistem mengenal 4 peran (kolom `users.role`); siswa bukan pengguna sistem, melainkan diwakili Admin.

| Peran | Persona & kebutuhan | Dashboard | Hak akses utama | Skor Jabatan (C1) |
| --- | --- | --- | --- | --- |
| Admin | Petugas TU/sarpras; mengelola inventaris, akun, dan semua tiket | `/admin/dashboard` | CRUD aset, semua tiket, input peminjaman siswa, Hak Veto, kelola pengguna, atur bobot SAW, ekspor laporan | 0 (tidak ikut SAW) |
| Kepsek | Kepala Sekolah; agendanya tidak boleh tergeser | `/admin/dashboard` | Aset, semua tiket, ekspor laporan, Hak Veto otomatis (tanpa kelola pengguna & bobot SAW) | 4 |
| Guru | Pengajar; butuh ruang/alat untuk KBM, ujian, ekskul | `/dashboard` | Ajukan, lihat, batalkan tiket sendiri; jadi penanggung jawab siswa | 3 |
| Staf | Tenaga kependidikan; butuh ruang untuk rapat/kegiatan | `/dashboard` | Ajukan, lihat, batalkan tiket sendiri | 2 |
| Siswa (non-user) | Peminjam yang diwakili Admin | — | Diajukan Admin dengan guru penanggung jawab (wajib peran Guru); tidak bisa meminjam aset *restricted* | Mengikuti skor guru penanggung jawab |

Semua peran dapat melihat notifikasi tiketnya dan mengganti password sendiri.

Akun awal dibuat lewat seeder (7 akun contoh) dengan password dari `SEED_USER_PASSWORD`; selanjutnya Admin mengelola akun lewat menu Pengguna. Akun yang dinonaktifkan tidak bisa login, tetapi riwayat tiketnya tetap tersimpan.

## 3. Fitur & User Stories

Prioritas memakai MoSCoW (M = Must, S = Should, C = Could). Status "Ada" berarti sudah terimplementasi di kode; "Belum" adalah usulan pengembangan.

| ID | Modul | User story | Prioritas | Status |
| --- | --- | --- | --- | --- |
| US-01 | Autentikasi | Sebagai pengguna, saya login dengan email & password lalu diarahkan ke dashboard sesuai peran. | M | Ada |
| US-02 | Autentikasi | Sebagai pengguna, saya logout dan sesi saya diakhiri. | M | Ada |
| US-03 | Dashboard | Sebagai Admin/Kepsek, saya melihat statistik aset & peminjaman (total, hari ini, per status) serta kalender semua booking. | M | Ada |
| US-04 | Dashboard | Sebagai Guru/Staf, saya melihat statistik pribadi, 5 jadwal mendatang, 5 pengajuan terakhir, dan kalender ketersediaan global. | M | Ada |
| US-05 | Aset | Sebagai Admin/Kepsek, saya menambah, mengubah, dan menghapus aset (nama, kategori, status, restricted siswa). | M | Ada |
| US-06 | Peminjaman | Sebagai Guru/Staf, saya mengajukan peminjaman (aset, tanggal, jam, tujuan, urgensi) dan langsung tahu hasilnya. | M | Ada |
| US-07 | Peminjaman | Sebagai Admin, saya mengajukan peminjaman atas nama siswa dengan guru penanggung jawab. | M | Ada |
| US-08 | SAW | Sebagai pengaju, jika jadwal bentrok saya ingin sistem memutuskan secara objektif dan menampilkan skor saya. | M | Ada |
| US-09 | Hak Veto | Sebagai Kepsek/Admin, pengajuan saya otomatis disetujui dan menolak booking lain yang bentrok. | M | Ada |
| US-10 | Riwayat | Sebagai Guru/Staf, saya melihat daftar & detail tiket saya (`#TKT-0001`). | M | Ada |
| US-11 | Riwayat | Sebagai Admin/Kepsek, saya memfilter semua peminjaman berdasarkan status, tanggal/rentang tanggal, dan aset. | M | Ada |
| US-12 | Pembatalan | Sebagai Guru/Staf, saya membatalkan tiket pending/approved milik saya dengan alasan. | M | Ada |
| US-13 | Pembatalan | Sebagai Admin/Kepsek, saya membatalkan paksa tiket pending/approved dengan alasan. | M | Ada |
| US-14 | Transparansi | Sebagai Admin, saya melihat perbandingan SAW dengan tiket yang bentrok di halaman detail. | S | Ada |
| US-15 | Notifikasi | Sebagai pengaju, saya mendapat notifikasi saat tiket saya ditolak karena tergeser atau dibatalkan pihak lain. | S | Ada (in-app; email via driver `log`) |
| US-16 | Pengguna | Sebagai Admin, saya mengelola akun pengguna (tambah, ubah peran, reset password, nonaktifkan). | S | Ada |
| US-17 | Profil | Sebagai pengguna, saya mengganti password sendiri. | S | Ada |
| US-18 | Konfigurasi SAW | Sebagai Admin, saya mengubah bobot kriteria tanpa mengubah kode. | C | Ada (bobot; skala tetap) |
| US-19 | Laporan | Sebagai Kepsek, saya mengekspor laporan pemakaian fasilitas per periode. | C | Ada (CSV/Excel; belum PDF) |
| US-20 | Ketersediaan | Sebagai pengaju, saya melihat slot kosong suatu aset sebelum mengajukan. | C | Belum |
| US-21 | Pengembalian | Sebagai Admin, saya mencatat serah-terima dan pengembalian alat beserta kondisinya. | C | Belum |

## 4. Alur Utama, Ruang Lingkup, Asumsi & Risiko

### 4.1 Alur pengajuan peminjaman

Setiap pengajuan langsung diputuskan: veto, otomatis, atau SAW.

```mermaid
flowchart TD
    A[Isi dan kirim form peminjaman] --> B[Validasi input dan aturan aset]
    B -- tidak valid --> A
    B -- valid --> C{Kepsek/Admin<br/>dan bukan siswa?}
    C -- ya --> R1[Approve langsung - Hak Veto<br/>tiket yang bentrok rejected + notifikasi]
    C -- tidak --> D[Simpan tiket - pending]
    D --> E{Bentrok dengan<br/>tiket aktif lain?}
    E -- tidak --> R2[Approve otomatis<br/>tidak ada pesaing di slot itu]
    E -- ya --> F{Ada tiket Kepsek/Admin<br/>di set bentrok?}
    F -- ya --> R3[Tiket baru ditolak - Hak Veto<br/>tiket Kepsek/Admin tetap approved]
    F -- tidak --> G[SAW: matriks, normalisasi, skor V]
    G --> H[Tiket baru menang: approved<br/>kalah: hanya tiket baru rejected]
```

Keputusan diambil seketika saat form dikirim, sehingga status `pending` hanya ada sesaat di dalam satu request. Pengguna langsung diarahkan ke detail tiket dengan pesan sukses, info (menang SAW), atau error (kalah SAW/veto). Semua cabang berakhir di halaman detail tiket beserta pesan hasilnya.

### 4.2 Ruang lingkup (rilis saat ini)

- Autentikasi berbasis sesi, otorisasi per peran, ganti password.
- Dashboard statistik + kalender (FullCalendar) untuk dua kelompok peran.
- CRUD aset (soft delete) dengan status dan flag restricted siswa.
- Pengajuan peminjaman (umum dan siswa), deteksi konflik, Hak Veto, SAW dengan bobot yang bisa diatur.
- Riwayat, detail tiket, filter, pembatalan, notifikasi, dan ekspor CSV.
- Manajemen pengguna oleh Admin.

### 4.3 Di luar ruang lingkup

- Registrasi mandiri dan reset password lewat email.
- Notifikasi WhatsApp; pengiriman email nyata butuh konfigurasi SMTP.
- Peminjaman berulang (mingguan), multi-hari, atau multi-aset dalam satu tiket.
- Pencatatan pengembalian/kondisi alat, denda, laporan PDF.
- Aplikasi mobile native dan API publik.

### 4.4 Asumsi & ketergantungan

- Satu aset hanya bisa dipakai satu peminjam pada satu waktu (tidak ada kapasitas/kuantitas).
- Siswa tidak memiliki akun; Admin menginput atas nama siswa.
- Zona waktu aplikasi Asia/Jakarta (`APP_TIMEZONE`); jam operasional fasilitas belum dibatasi.
- Kalender memuat FullCalendar dari CDN jsDelivr sehingga butuh internet di sisi klien.

### 4.5 Risiko produk

| Risiko | Dampak | Mitigasi | Status |
| --- | --- | --- | --- |
| Tiket approved bisa digeser pengajuan baru yang skornya lebih tinggi | Pengguna kehilangan jadwal | Pemilik tiket yang tergeser menerima notifikasi beserta alasan | Dimitigasi |
| Kriteria Lead Time terbalik | Pengaju awal justru kalah | C3 diubah menjadi benefit | Selesai |
| Tidak ada notifikasi | Pengguna tidak tahu tiketnya ditolak | Notifikasi in-app + email | Selesai (email perlu SMTP) |
| Akun default berpassword `password` | Akun mudah diambil alih | Password seeder dari `.env`, wajib di production; menu Ganti Password | Selesai untuk seeding baru; akun lama perlu diganti manual |
| Aplikasi dibuka dari perangkat lain di jaringan sekolah | Akses tanpa izin bila konfigurasi masih mode development | Ganti password demo, `APP_DEBUG=false`, audit keamanan | Terbuka (saat ini hanya lokal) |
