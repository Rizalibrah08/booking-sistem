# SRS — MBS Booking (Sistem Pendukung Keputusan Peminjaman Fasilitas)

> Software Requirements Specification · diperbarui 28 November 2026 · pasangan dokumen: [PRD.md](PRD.md)

## 5. Pendahuluan & Arsitektur Sistem

### 5.1 Tujuan dan cakupan SRS

SRS ini menetapkan kebutuhan fungsional, data, antarmuka, dan non-fungsional MBS Booking agar bisa dipakai sebagai acuan pengembangan, pengujian (black-box/white-box), dan penerimaan. Kebutuhan berstatus **Ada** sudah terimplementasi; **Usulan** adalah pengembangan berikutnya.

### 5.2 Definisi

| Istilah | Arti |
| --- | --- |
| SAW | Simple Additive Weighting: skor = jumlah bobot × nilai ternormalisasi |
| Hak Veto | Prioritas mutlak tiket Kepsek/Admin (non-siswa) atas tiket lain yang bentrok |
| Konflik | Tiket aktif (pending/approved) pada aset & tanggal sama dengan rentang jam beririsan |
| Lead Time | Jarak hari antara tanggal pengajuan dan tanggal pakai |
| Guarantor | Guru penanggung jawab untuk peminjaman siswa |
| Restricted | Aset yang tidak boleh dipinjam atas nama siswa |
| Tiket | Satu record `peminjamans`, ditampilkan sebagai `#TKT-` + id 4 digit |

### 5.3 Arsitektur

Monolit Laravel berlapis dengan service SAW di tengah.

```mermaid
flowchart TD
    B[Browser: Blade + Tailwind CSS v4 + FullCalendar 6.1.10 - CDN]
    B --> R[routes/web.php - guest, auth, admin, guru]
    R --> M[Middleware: auth, guest, role:*]
    M --> CA[Controllers Admin/Kepsek<br/>Aset, Peminjaman, Pengguna, SAW]
    M --> CU[Auth & Akun<br/>login, profil, notifikasi]
    M --> CG[Controllers Guru/Staf<br/>Dashboard, Peminjaman]
    CA --> FR[Form Requests: validasi input]
    CG --> FR
    FR --> S[BookingService + SawCalculatorService]
    S --> E[Eloquent Model: User, Asset, Peminjaman, Setting + Notification]
    E --> DB[(MySQL / MariaDB: users, assets, peminjamans,<br/>settings, notifications, sessions)]
```

Aplikasi berupa monolit MVC server-rendered tanpa API terpisah. Semua pembuatan dan pembatalan tiket lewat `app/Services/BookingService.php` (transaksi + kunci baris aset + notifikasi), sedangkan keputusan Hak Veto dan SAW ada di `app/Services/SawCalculatorService.php`. Controller Admin dan Guru/Staf hanya memvalidasi input lalu memanggil service ini.

### 5.4 Lingkungan & teknologi

| Komponen | Versi / pilihan |
| --- | --- |
| PHP | ≥ 8.2 (diuji di 8.5) |
| Framework | Laravel 12, Laravel Tinker |
| Build frontend | Vite 7, `laravel-vite-plugin` 2, Tailwind CSS 4 |
| Kalender | FullCalendar 6.1.10 + locale `id` (jsDelivr) |
| Database | MySQL 8 / MariaDB (default); SQLite in-memory untuk test |
| Zona waktu | `APP_TIMEZONE`, default Asia/Jakarta |
| Sesi, cache, antrean | Driver `database` |
| Notifikasi | Channel `database` + `mail` (default driver `log`) |
| Testing | PHPUnit 11 (108 test), Playwright (POM, 3 browser), Postman/Newman, JMeter, OWASP ZAP, PHPStan level 6 |
| Dev tools | Laravel Pint, Pail, Sail, Collision |

## 6. Kebutuhan Fungsional

### 6.1 Autentikasi & otorisasi

| ID | Kebutuhan | Status |
| --- | --- | --- |
| FR-01 | Sistem menerima login email + password (`email` wajib format email) dan mendukung opsi *remember me*. | Ada |
| FR-02 | Setelah 5 percobaan gagal per kombinasi email+IP, login dikunci sementara dan menampilkan sisa detik. | Ada |
| FR-03 | Setelah login, sesi diregenerasi; Admin/Kepsek diarahkan ke `/admin/dashboard`, Guru/Staf ke `/dashboard`. | Ada |
| FR-04 | Logout menghapus sesi, meregenerasi token CSRF, dan kembali ke `/login`. | Ada |
| FR-05 | Middleware `role` menolak akses dengan HTTP 403 bila peran tidak diizinkan; menu Pengguna & Pengaturan SAW khusus Admin. | Ada |
| FR-06 | Guru/Staf hanya boleh melihat dan membatalkan tiket miliknya (`user_id` = user login), selain itu 403. | Ada |
| FR-07 | Pengguna mengganti password sendiri dengan memasukkan password lama; password baru ≥ 8 karakter dan berbeda dari yang lama. | Ada |
| FR-08 | Akun yang dinonaktifkan (soft delete) tidak dapat login. | Ada |

### 6.2 Dashboard

| ID | Kebutuhan | Status |
| --- | --- | --- |
| FR-10 | Dashboard Admin menampilkan: total aset, aset tersedia, total peminjaman, peminjaman hari ini, jumlah per status (pending/approved/rejected/canceled), total user. | Ada |
| FR-11 | Dashboard Admin menampilkan 10 tiket terbaru dan daftar pemakaian hari ini urut jam mulai. | Ada |
| FR-12 | Kalender Admin menampilkan semua tiket approved (hijau), pending (kuning), rejected (merah) yang tertaut ke detail tiket. | Ada |
| FR-13 | Dashboard Guru/Staf menampilkan statistik pribadi, 5 jadwal approved mendatang, dan 5 pengajuan terakhir. | Ada |
| FR-14 | Kalender Guru/Staf menampilkan tiket orang lain (abu-abu, tanpa tautan) dan tiket sendiri; tiket rejected milik orang lain disembunyikan. | Ada |

### 6.3 Manajemen aset (Admin/Kepsek)

| ID | Kebutuhan | Status |
| --- | --- | --- |
| FR-20 | Menampilkan daftar aset terbaru, 15 per halaman, beserta jumlah peminjaman tiap aset. | Ada |
| FR-21 | Menambah/mengubah aset: `nama_aset` wajib (≤ 255), `kategori` ∈ {ruangan, alat}, `status` ∈ {tersedia, rusak, maintenance}, `is_restricted_for_student` boolean. | Ada |
| FR-22 | Menghapus aset secara soft delete; riwayat tiket tetap tersimpan dan detail tiket lama tetap bisa dibuka. | Ada |
| FR-23 | Aset yang masih punya tiket pending/approved mulai hari ini tidak dapat dihapus; sistem menampilkan jumlah jadwal aktifnya. | Ada |

### 6.4 Pengajuan peminjaman

| ID | Kebutuhan | Status |
| --- | --- | --- |
| FR-30 | Form meminta: aset (aktif & berstatus tersedia), tanggal pakai ≥ hari ini, jam mulai & selesai (H:i, selesai > mulai), tujuan (≤ 1000 karakter), urgensi ∈ {1 Ekskul, 2 Rapat, 3 KBM, 4 Ujian}. | Ada |
| FR-31 | Aset berstatus selain `tersedia` ditolak dengan pesan validasi. | Ada |
| FR-32 | Hanya Admin/Kepsek yang dapat menandai pengajuan sebagai peminjaman siswa; `nama_siswa` dan `guarantor_id` menjadi wajib. | Ada |
| FR-33 | Pengajuan siswa pada aset restricted ditolak dengan pesan validasi. | Ada |
| FR-34 | Sistem menghitung `lead_time_score` dari selisih hari tanggal pengajuan ke tanggal pakai: ≥ 7 hari = 3, 3–6 hari = 2, < 3 hari = 1. | Ada |
| FR-35 | Pengajuan untuk hari ini dengan jam mulai yang sudah lewat ditolak ("Jam mulai sudah lewat untuk hari ini"). | Ada |
| FR-36 | `guarantor_id` wajib akun aktif berperan Guru. | Ada |

### 6.5 Deteksi konflik, Hak Veto, dan SAW

| ID | Kebutuhan | Status |
| --- | --- | --- |
| FR-40 | Konflik = tiket dengan `asset_id` dan tanggal pakai sama, `jam_mulai` < jam selesai tiket baru, `jam_selesai` > jam mulai tiket baru, status bukan rejected/canceled. | Ada |
| FR-41 | Setiap tiket baru disimpan `pending`, lalu diputuskan dalam satu transaksi yang mengunci baris aset, sehingga pengajuan bersamaan untuk aset yang sama diproses berurutan. | Ada |
| FR-42 | Bila tidak ada tiket aktif lain yang beririsan, tiket baru langsung `approved`. | Ada |
| FR-43 | Tiket baru non-siswa milik Admin/Kepsek (Hak Veto) langsung `approved`; semua tiket yang beririsan dengannya menjadi `rejected` dengan alasan "Otomatis ditolak: Hak Veto Admin / Kepala Sekolah." | Ada |
| FR-44 | Bila salah satu tiket yang beririsan adalah tiket Hak Veto, hanya tiket baru yang `rejected`; tiket lain tidak berubah. | Ada |
| FR-45 | Selain itu, SAW dihitung atas tiket baru + tiket yang beririsan dengannya. Matriks: C1 = skor jabatan peminjam (atau guarantor bila siswa), C2 = `urgensi_score`, C3 = `lead_time_score`. | Ada |
| FR-46 | Normalisasi: semua kriteria bertipe benefit (r = x / max), dengan pengaman pembagian nol. Bobot default C1 0,40; C2 0,35; C3 0,25; Admin dapat mengubahnya (total wajib 1,00). | Ada |
| FR-47 | Skor V = Σ w × r dibulatkan 4 desimal. Bila tiket baru tertinggi: tiket baru `approved` dan semua tiket yang beririsan dengannya `rejected` beserta skornya. Bila kalah: hanya tiket baru `rejected` dengan alasan "Ditolak oleh SAW: skor akhir {V} (kalah dari #{id})". | Ada |
| FR-48 | Keputusan veto/SAW berjalan dalam transaksi database dan dicatat ke log. | Ada |
| FR-49 | Skor seri dimenangkan tiket yang diajukan lebih dulu (`created_at`, lalu `id`). | Ada |
| FR-50 | Tiket lama yang tidak saling beririsan tidak pernah saling menolak. | Ada |
| FR-51 | Pemilik tiket yang ditolak karena tergeser tiket baru menerima notifikasi. | Ada |

Rumus skor SAW dengan bobot default (w dapat diubah Admin):

```
V_i = 0,40 · r(i,C1) + 0,35 · r(i,C2) + 0,25 · r(i,C3)
```

### 6.6 Riwayat, detail, dan pembatalan

| ID | Kebutuhan | Status |
| --- | --- | --- |
| FR-60 | Admin/Kepsek melihat semua tiket (15/halaman) dengan filter status, tanggal pakai, rentang tanggal (dari–sampai), dan aset; filter dipertahankan saat berpindah halaman. | Ada |
| FR-61 | Guru/Staf melihat daftar tiket miliknya, 15/halaman, terbaru di atas. | Ada |
| FR-62 | Halaman detail Admin menampilkan data tiket, data siswa & guarantor, skor SAW, dan daftar tiket lain yang bentrok. | Ada |
| FR-63 | Admin/Kepsek dapat membatalkan tiket dengan alasan wajib (≤ 500 karakter); alasan disimpan dengan awalan "Dibatalkan oleh [nama]:" dan pemilik tiket dinotifikasi. | Ada |
| FR-64 | Guru/Staf dapat membatalkan tiket miliknya; alasan disimpan dengan awalan "Dibatalkan oleh peminjam:". | Ada |
| FR-65 | Pembatalan hanya untuk tiket pending/approved; selain itu ditolak dan alasan lama tidak tertimpa. | Ada |
| FR-66 | Saat tiket approved dibatalkan, tiket yang sebelumnya kalah di slot itu dievaluasi ulang. | Usulan |

### 6.7 Kebutuhan pengembangan berikutnya

| ID | Kebutuhan | Status |
| --- | --- | --- |
| FR-70 | Admin mengelola pengguna: cari/filter, tambah, ubah (peran, password opsional), nonaktifkan; skor jabatan otomatis dari peran; Admin tidak bisa menonaktifkan atau mengubah peran akunnya sendiri. | Ada |
| FR-71 | Notifikasi in-app (badge jumlah belum dibaca, daftar, tandai dibaca) + email saat tiket tergeser atau dibatalkan pihak lain; kegagalan email tidak menggagalkan keputusan. | Ada |
| FR-72 | Halaman pengaturan bobot SAW dengan total live, validasi total 1,00, dan tombol kembali ke default. | Ada |
| FR-73 | Ekspor tiket sesuai filter ke CSV (UTF-8 + BOM, pemisah `;`) yang bisa dibuka di Excel. | Ada |
| FR-74 | Jejak audit (waktu, pelaku, tindakan, objek, IP) untuk login berhasil/gagal, keputusan tiket, pembatalan, perubahan aset, pengguna, dan bobot SAW; halaman Jejak Audit khusus Admin dengan filter tindakan dan tanggal. Password yang dicoba tidak pernah disimpan. | Ada |
| FR-75 | Ekspor PDF dan pengaturan skala kriteria (bukan hanya bobot). | Usulan |
| FR-76 | Admin dapat menghapus data pribadi pengguna atas permintaan subjek data (UU No. 27/2022 tentang PDP): nama dan email diganti nilai anonim, password diacak, notifikasi dihapus, akun dinonaktifkan; tiket tetap diarsipkan secara anonim. Admin tidak dapat menghapus data pribadinya sendiri. | Ada |

## 7. Model Data

Lima tabel domain: `users` 1–N `peminjamans` (sebagai peminjam dan sebagai guarantor), `assets` 1–N `peminjamans`, `settings` (konfigurasi key-value), dan `notifications` (notifikasi per pengguna). Tabel bawaan Laravel: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. Migrasi baru 28 Nov 2026: `2026_11_28_000001` sampai `000003`.

### 7.1 users

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| id | bigint PK | auto increment |
| name | varchar(255) | wajib |
| email | varchar(255) | wajib, unik |
| email_verified_at | timestamp | nullable (tidak dipakai) |
| password | varchar(255) | hash bcrypt (cast `hashed`, 12 rounds) |
| role | enum(admin, kepsek, guru, staf) | default `guru` |
| jabatan_score | tinyint unsigned | diisi otomatis dari peran (Kepsek 4, Guru 3, Staf 2, Admin 0) |
| deleted_at | timestamp | nullable; terisi = akun dinonaktifkan |
| remember_token, created_at, updated_at | — | bawaan |

### 7.2 assets

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| id | bigint PK | auto increment |
| nama_aset | varchar(255) | wajib |
| kategori | enum(ruangan, alat) | wajib |
| status | enum(tersedia, rusak, maintenance) | default `tersedia` |
| is_restricted_for_student | boolean | default false |
| deleted_at | timestamp | nullable; terisi = aset dihapus (soft delete) |
| created_at, updated_at | timestamp | bawaan |

### 7.3 peminjamans

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| id | bigint PK | tampil sebagai `#TKT-0001` |
| user_id | FK → users.id | wajib, `ON DELETE CASCADE` |
| asset_id | FK → assets.id | wajib, `ON DELETE CASCADE` |
| tgl_pakai | date | wajib |
| jam_mulai, jam_selesai | time | wajib, selesai > mulai |
| tujuan | text | wajib |
| is_student_borrower | boolean | default false |
| nama_siswa | varchar(255) | nullable; wajib bila siswa |
| guarantor_id | FK → users.id | nullable, `ON DELETE SET NULL` |
| urgensi_score | tinyint unsigned | 1–4, default 1 |
| lead_time_score | tinyint unsigned | 1–3, default 1 |
| saw_final_score | float | nullable; terisi hanya bila SAW berjalan |
| status | enum(pending, approved, rejected, canceled) | default `pending` |
| cancel_reason | text | nullable; alasan tolak/batal |
| created_at, updated_at | timestamp | `created_at` = waktu pengajuan |

Indeks komposit `idx_conflict_check` (`asset_id`, `tgl_pakai`, `jam_mulai`, `jam_selesai`) mempercepat query konflik.

Foreign key `user_id` dan `asset_id` tetap `ON DELETE CASCADE`, tetapi aplikasi hanya melakukan soft delete sehingga cascade tidak terpicu. Relasi `user`, `asset`, dan `guarantor` memuat data yang sudah di-soft-delete agar riwayat tetap tampil.

### 7.4 settings

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| key | varchar(255) PK | mis. `saw_weights` |
| value | text | JSON; `saw_weights` = `{"C1":0.4,"C2":0.35,"C3":0.25}` |
| created_at, updated_at | timestamp | bawaan |

### 7.5 notifications

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| id | uuid PK | bawaan Laravel |
| type | varchar | `App\Notifications\PeminjamanStatusChanged` |
| notifiable_type, notifiable_id | morphs | penerima (User) |
| data | text | JSON: tiket, status, aset, tanggal, ringkasan, alasan, url |
| read_at | timestamp | nullable; terisi saat dibaca |
| created_at, updated_at | timestamp | bawaan |

### 7.6 Siklus status tiket

| Dari | Ke | Pemicu | Notifikasi ke pemilik |
| --- | --- | --- | --- |
| (baru) | pending | Setiap pengajuan, sesaat sebelum diputuskan | — |
| pending | approved | Tidak ada konflik, Hak Veto, atau menang SAW | — |
| pending | rejected | Kalah SAW atau slot dipegang tiket Hak Veto | — (pengaju langsung melihat hasilnya) |
| approved | rejected | Tergeser tiket baru yang menang SAW atau Hak Veto | Ya |
| pending / approved | canceled | Dibatalkan peminjam | — |
| pending / approved | canceled | Dibatalkan Admin/Kepsek | Ya |

Status rejected dan canceled bersifat final; tidak ada fitur ajukan ulang dari tiket yang sama.

## 8. Spesifikasi Rute & Antarmuka

Seluruh antarmuka berupa rute web (HTML + form POST/PUT dengan token CSRF); tidak ada REST API. Sumber: `routes/web.php`.

### 8.1 Rute aplikasi

| Method | URI | Nama rute | Middleware | Aksi |
| --- | --- | --- | --- | --- |
| GET | `/` | — | guest | Redirect ke login |
| GET | `/login` | `login` | guest | Form login |
| POST | `/login` | — | guest | Proses login (rate limit 5x) |
| POST | `/logout` | `logout` | auth | Logout |
| GET / PUT | `/profil/password` | `profile.password.edit` / `.update` | auth | Ganti password |
| GET | `/notifikasi` | `notifications.index` | auth | Daftar notifikasi |
| GET | `/notifikasi/{id}` | `notifications.read` | auth | Tandai dibaca lalu buka tiket |
| POST | `/notifikasi/baca-semua` | `notifications.read-all` | auth | Tandai semua dibaca |
| GET | `/admin/dashboard` | `admin.dashboard` | auth, role:admin,kepsek | Dashboard admin |
| GET/POST/PUT/DELETE | `/admin/assets...` | `admin.assets.*` (resource tanpa show) | auth, role:admin,kepsek | CRUD aset |
| GET | `/admin/peminjamans` | `admin.peminjamans.index` | auth, role:admin,kepsek | Semua tiket + filter `status`, `tgl_pakai`, `dari`, `sampai`, `asset_id` |
| GET | `/admin/peminjamans/export` | `admin.peminjamans.export` | auth, role:admin,kepsek | Unduh CSV sesuai filter |
| GET | `/admin/peminjamans/create` | `admin.peminjamans.create` | auth, role:admin,kepsek | Form tiket (termasuk siswa) |
| POST | `/admin/peminjamans` | `admin.peminjamans.store` | auth, role:admin,kepsek | Simpan + veto/SAW |
| GET | `/admin/peminjamans/{peminjaman}` | `admin.peminjamans.show` | auth, role:admin,kepsek | Detail + perbandingan konflik |
| PUT | `/admin/peminjamans/{peminjaman}/cancel` | `admin.peminjamans.cancel` | auth, role:admin,kepsek | Batalkan tiket |
| GET/POST/PUT/DELETE | `/admin/users...` | `admin.users.*` (resource tanpa show) | auth, role:admin | Kelola pengguna |
| GET / PUT / DELETE | `/admin/pengaturan/saw` | `admin.settings.saw.edit` / `.update` / `.reset` | auth, role:admin | Bobot SAW |
| DELETE | `/admin/users/{user}/anonymize` | `admin.users.anonymize` | auth, role:admin | Hapus data pribadi (FR-76) |
| GET | `/admin/audit` | `admin.audit.index` | auth, role:admin | Jejak audit + filter `action`, `dari`, `sampai` |
| GET | `/dashboard` | `guru.dashboard` | auth, role:guru,staf | Dashboard guru/staf |
| GET | `/peminjamans` | `guru.peminjamans.index` | auth, role:guru,staf | Tiket saya |
| GET | `/peminjamans/create` | `guru.peminjamans.create` | auth, role:guru,staf | Form ajukan |
| POST | `/peminjamans` | `guru.peminjamans.store` | auth, role:guru,staf | Simpan + SAW |
| GET | `/peminjamans/{peminjaman}` | `guru.peminjamans.show` | auth, role:guru,staf | Detail tiket sendiri |
| PUT | `/peminjamans/{peminjaman}/cancel` | `guru.peminjamans.cancel` | auth, role:guru,staf | Batalkan tiket sendiri |
| GET | `/up` | — | — | Health check Laravel |

Total 39 rute (`php artisan route:list --except-vendor`).

### 8.2 Payload form pengajuan (`POST /peminjamans`, `POST /admin/peminjamans`)

| Field | Tipe | Aturan |
| --- | --- | --- |
| asset_id | integer | wajib, ada di `assets` (tidak terhapus), status tersedia, tidak restricted bila siswa |
| tgl_pakai | date | wajib, ≥ hari ini |
| jam_mulai | `H:i` | wajib; bila tanggal = hari ini, harus setelah jam sekarang |
| jam_selesai | `H:i` | wajib, setelah `jam_mulai` |
| tujuan | string | wajib, ≤ 1000 |
| urgensi_score | integer | wajib, 1–4 |
| is_student_borrower | boolean | opsional; diabaikan (dipaksa false) di rute Guru/Staf |
| nama_siswa | string | wajib bila siswa, ≤ 255 |
| guarantor_id | integer | wajib bila siswa; akun aktif berperan Guru |

### 8.3 Respons

Semua aksi tulis mengembalikan redirect 302 dengan flash message `success`, `info`, atau `error`; kegagalan validasi kembali ke form dengan pesan per field (bahasa Indonesia). Akses tanpa hak → 403; tanpa login → redirect ke `/login`.

### 8.4 Integrasi eksternal

- **FullCalendar 6.1.10** dan locale `id` dimuat dari `cdn.jsdelivr.net` di kedua dashboard; event dibentuk server sebagai JSON (`title`, `start`, `end`, `color`, `url`).
- **Mail**: notifikasi dikirim lewat channel mail; default driver `log` (tercatat di `storage/logs/laravel.log`). Isi `MAIL_*` dengan SMTP agar email benar-benar terkirim.
- Tidak ada integrasi SSO, WhatsApp, atau layanan pihak ketiga lainnya.

## 9. Kebutuhan Non-Fungsional, Keamanan & Deployment

Kebutuhan non-fungsional dirumuskan dengan format terukur dari materi P3: *Sistem harus [aksi] dalam waktu [batas] untuk [persentil] saat [kondisi]*. Hasil pengukurannya ada di laporan pengujian dan `docs/hasil-uji/`.

| ID | Kategori | Kebutuhan terukur | Cara verifikasi | Status |
|---|---|---|---|---|
| NFR-PERF-01 | Kinerja (load) | Sistem harus melayani login, dashboard, dan halaman tiket dalam waktu < 2 detik untuk 95% permintaan saat 25 pengguna bersamaan, dengan error rate < 1%. | JMeter, `tests/performance/` | Diuji |
| NFR-PERF-02 | Kinerja (stress) | Saat beban melampaui kapasitas, sistem harus menurun secara bertahap (respons melambat, bukan crash/HTTP 500 massal) dan pulih normal ≤ 1 menit setelah beban turun. | JMeter 50 → 100 VU + fase pemulihan | Diuji |
| NFR-PERF-03 | Kinerja (soak) | Sistem harus mempertahankan waktu respons dan pemakaian memori yang stabil (tanpa tren naik) selama beban normal berkelanjutan. | JMeter soak + sampling memori proses | Diuji (durasi diperpendek) |
| NFR-PERF-04 | Kinerja (keputusan) | Pengajuan + keputusan veto/SAW selesai < 2 detik untuk ≤ 50 tiket bentrok. | Feature test, log | Ada |
| NFR-SEC-01 | Keamanan (kerentanan) | Pemindaian OWASP ZAP terhadap aplikasi tidak boleh menyisakan temuan berisiko High yang relevan. | OWASP ZAP | Diuji |
| NFR-SEC-02 | Keamanan (dependensi) | `composer audit` tidak boleh melaporkan advisory Critical/High pada dependensi produksi. | `composer audit` di CI | Diuji |
| NFR-SEC-03 | Keamanan (akses) | Setiap halaman hanya dapat dibuka peran yang berhak (HTTP 403/redirect login bila tidak); login dikunci setelah 5 percobaan gagal per email+IP. | PHPUnit, Newman, E2E TC-01/TC-02 | Ada |
| NFR-SEC-04 | Keamanan (data) | Password di-hash bcrypt; CSRF untuk semua form; escape output Blade; sesi diregenerasi saat login. | Kode, PHPUnit | Ada |
| NFR-SEC-05 | Akuntabilitas | Setiap tindakan penting tercatat di jejak audit dengan waktu, pelaku, dan tindakan. | `AuditAndPrivacyTest` | Ada |
| NFR-SEC-06 | Privasi (UU PDP) | Data pribadi pengguna dapat dihapus atas permintaan tanpa merusak arsip tiket. | `AuditAndPrivacyTest`, FR-76 | Ada |
| NFR-COMP-01 | Kompatibilitas | Seluruh alur black-box harus lulus di Chromium, Firefox, dan WebKit. | Playwright 3 browser | Diuji |
| NFR-USAB-01 | Usabilitas | Antarmuka dan pesan validasi berbahasa Indonesia; tampilan pas hingga lebar 390 piksel tanpa scroll horizontal halaman. | E2E TC-13-01, sesi eksplorasi | Ada |
| NFR-INT-01 | Integritas | Pengajuan bersamaan untuk aset yang sama diserialisasi (transaksi + `lockForUpdate`); riwayat tiket tidak hilang saat aset/pengguna dihapus (soft delete). | Kode, PHPUnit | Ada (row lock efektif di MySQL) |
| NFR-MAINT-01 | Maintainability | Tidak ada method dengan kompleksitas siklomatis V(G) > 10; PHPStan level 6 tanpa temuan dan tanpa baseline. | Skrip V(G), PHPStan | Ada |
| NFR-MAINT-02 | Keteruji | Code coverage baris ≥ 80% untuk `app/`; seluruh suite otomatis berjalan di CI pada setiap push. | Xdebug coverage, GitHub Actions | Ada |
| NFR-OBS-01 | Observabilitas | Keputusan veto/SAW dan kegagalan kirim notifikasi dicatat ke log; endpoint `/up` untuk health check. | Log, `/up` | Ada |

### 9.1 Instalasi & deployment

1. Prasyarat: PHP ≥ 8.2 (ekstensi standar Laravel; `pdo_sqlite` untuk menjalankan test), Composer, Node.js, MySQL 8/MariaDB.
2. `composer install`, salin `.env.example` ke `.env`, `php artisan key:generate`; atur `DB_*`, `APP_TIMEZONE=Asia/Jakarta`, dan `SEED_USER_PASSWORD`.
3. `php artisan migrate` (termasuk 3 migrasi baru), lalu `php artisan db:seed` hanya untuk data awal; ganti password lewat menu Ganti Password.
4. `npm install && npm run build` untuk aset Vite (wajib diulang setiap ada perubahan view/kelas Tailwind).
5. Uji: `php -d extension=pdo_sqlite vendor/bin/phpunit`.
6. Bila dibuka di jaringan: `APP_DEBUG=false`, isi `MAIL_*` dengan SMTP, dan `php artisan config:cache route:cache view:cache`.

## 10. Temuan Teknis, Gap & Rekomendasi

13 dari 14 temuan sudah diperbaiki per 28 November 2026 dan dicakup test otomatis; satu yang masih terbuka adalah kalender (T-10).

| ID | Temuan | Prioritas | Perbaikan | Status |
| --- | --- | --- | --- | --- |
| T-01 | C3 Lead Time bertipe cost padahal skornya "makin awal makin besar", sehingga pengaju H-7 dapat 0,33 dan pengaju hari-H dapat 1,00. | Tinggi | C3 menjadi benefit; contoh README dihitung ulang (Budi 1,0000, Dewi 0,5250). | Selesai |
| T-02 | Set konflik diambil dari semua tiket yang beririsan dengan tiket baru, sehingga tiket lama yang tidak saling bentrok ikut ditolak. | Tinggi | Keputusan hanya untuk tiket baru: menang = yang beririsan ditolak; kalah = hanya tiket baru ditolak. | Selesai |
| T-03 | Tiket approved bisa berubah rejected tanpa pemberitahuan. | Tinggi | Tetap bisa digeser (agar SAW tetap bermakna), pemilik kini dinotifikasi. | Selesai |
| T-04 | Tanpa penguncian; dua pengajuan bersamaan bisa sama-sama approved. | Sedang | `BookingService`: transaksi + `lockForUpdate` pada aset. | Selesai |
| T-05 | Skor seri bergantung urutan query. | Sedang | Tie-breaker `created_at`, lalu `id`. | Selesai |
| T-06 | Admin bisa membatalkan tiket rejected/canceled dan menimpa alasan. | Sedang | Pembatalan hanya untuk pending/approved. | Selesai |
| T-07 | Hapus aset/pengguna menghapus riwayat tiket (cascade). | Sedang | Soft delete; aset dengan jadwal aktif tidak bisa dihapus. | Selesai |
| T-08 | `guarantor_id` cukup ada di `users`. | Sedang | Wajib akun aktif berperan Guru. | Selesai |
| T-09 | Jam yang sudah lewat hari ini tetap diterima. | Rendah | Validasi jam mulai > sekarang bila tanggal = hari ini. | Selesai |
| T-10 | Kalender memuat semua tiket tanpa batas; Guru/Staf melihat nama pemilik tiket lain. | Rendah | Belum: endpoint JSON per rentang tanggal, tampilkan "Terpakai" tanpa nama. | Terbuka |
| T-11 | Dokumen black-box tidak sesuai perilaku kode. | Rendah | Diselaraskan + skenario baru (aset, pengguna, SAW, profil, notifikasi). | Selesai |
| T-12 | `.env.example` masih default Laravel/SQLite. | Rendah | Nama aplikasi, locale `id`, MySQL, zona waktu, `SEED_USER_PASSWORD`. | Selesai |
| T-13 | Cakupan test minim (4 unit test). | Sedang | 108 test unit + feature (coverage baris 95,70%); `ExampleTest` diperbaiki. | Selesai |
| T-14 | Logika simpan tiket Admin dan Guru terduplikasi. | Rendah | Disatukan di `BookingService`. | Selesai |

Temuan tambahan saat perbaikan, juga sudah ditangani: deteksi konflik dan statistik "hari ini" tidak berfungsi di SQLite (diganti `whereDate`), zona waktu UTC (kini Asia/Jakarta), dan halaman bertabel melebar di layar HP (layout diberi `min-w-0`).

### 10.1 Sisa pekerjaan

- [ ] Jalankan `php artisan migrate` di database lokal.
- [ ] T-10: batasi data kalender per rentang tanggal dan sembunyikan nama pemilik tiket lain.
- [ ] FR-66: evaluasi ulang tiket yang kalah saat tiket pemenang dibatalkan.
- [ ] Konfigurasi SMTP bila email notifikasi ingin benar-benar terkirim.
- [ ] Audit keamanan (`/security-review`, `composer audit`, `npm audit`) sebelum aplikasi dibuka di jaringan sekolah.

### 10.2 Keputusan yang sudah diambil

- Tiket approved **boleh** digeser pengajuan baru dengan skor lebih tinggi; pemiliknya wajib dinotifikasi. Mengunci tiket approved akan membuat SAW tidak pernah berjalan, karena setiap pengajuan langsung diputuskan.
- Guru penanggung jawab siswa **hanya** akun berperan Guru (Kepsek tidak).
- Masih terbuka: jam operasional fasilitas dan batas durasi maksimal per tiket.
