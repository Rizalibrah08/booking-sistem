# Kontrol Keamanan dan Audit TI — MBS Booking

> 28 November 2026 · kerangka: materi P1 (COSO, lapisan pertahanan, audit basis data, CAATT, troubleshooting) · pasangan: [PEMELIHARAAN.md](PEMELIHARAAN.md), [STRATEGI_PENGUJIAN.md](STRATEGI_PENGUJIAN.md)

Kontrol utama MBS Booking sudah berjalan dan teruji otomatis: akses berbasis peran, pembatasan login, CSRF, hash password, jejak audit, dan penghapusan data pribadi. Sisa risiko ada pada konfigurasi server bila aplikasi dibuka di jaringan sekolah (HTTPS, `APP_DEBUG`, header keamanan) dan pada beberapa utang teknis yang tercatat di bawah.

## 1. Pemetaan Pilar Pengendalian Internal (COSO)

| Pilar | Penerapan di MBS Booking |
|---|---|
| Lingkungan pengendalian | Peran jelas (Admin, Kepsek, Guru, Staf); hanya Admin yang mengelola akun dan bobot SAW |
| Penilaian risiko | Register risiko di laporan pengujian, technical debt di PEMELIHARAAN.md, audit dependensi di CI |
| Aktivitas pengendalian | Otorisasi per rute, pemisahan kewenangan (pengaju tidak bisa menyetujui tiketnya sendiri — keputusan oleh aturan SAW/Hak Veto), validasi input, soft delete |
| Informasi & komunikasi | Notifikasi ke pemilik tiket, alasan penolakan beserta skor SAW, pesan validasi berbahasa Indonesia |
| Pemantauan | Menu Jejak Audit, log aplikasi, pipeline CI, tinjauan mingguan (Bagian 5) |

## 2. Lapisan Pertahanan

| Lapisan (P1) | Kontrol | Bukti |
|---|---|---|
| Keamanan bawaan | CSRF pada semua form, escape output Blade, sesi diregenerasi saat login | Newman folder 01 (419 tanpa token), kode |
| Least privilege | Middleware `role:*`; menu Pengguna, Pengaturan SAW, Jejak Audit khusus Admin | E2E TC-02, `AdminToolsTest` |
| Isolasi | Guru/Staf hanya bisa melihat dan membatalkan tiket miliknya | `CrudPagesTest::test_guru_cannot_view_or_cancel_others_ticket` |
| Kepercayaan (autentikasi) | Login email+password, kunci 5 percobaan per email+IP, akun nonaktif/anonim tidak bisa login | E2E TC-01-05, TC-09-04 |
| Pemisahan kewenangan | Admin tidak bisa menonaktifkan, mengubah peran, atau menganonimkan akunnya sendiri | `CrudPagesTest`, `AuditAndPrivacyTest` |
| Enkripsi | Password bcrypt (12 rounds); HTTPS dipaksa saat `APP_ENV=production` | `AppServiceProvider`, `config/hashing` |
| Auditing | Tabel `activity_logs`: waktu, pelaku, tindakan, objek, IP | `AuditAndPrivacyTest` |

## 3. Audit Basis Data

| Bagian (P1) | Hasil |
|---|---|
| Kontrol akses (RBAC) | Kolom `users.role` + middleware; tidak ada akses SQL langsung dari pengguna |
| Uji penetrasi (SQL injection) | Semua query lewat Eloquent/Query Builder dengan parameter terikat; filter daftar tiket & audit memakai `where` berparameter. Pemindaian aktif ZAP: lihat Bagian 4 |
| Integritas data & referensial | Foreign key `user_id`, `asset_id`, `guarantor_id`; indeks konflik; transaksi + row lock saat keputusan; soft delete menjaga riwayat |
| Analisis log & jejak audit | `activity_logs` mencatat waktu, pengguna, tindakan; email/password yang dicoba saat login gagal tidak disimpan |

## 4. Hasil Pemindaian dan Audit Dependensi

### 4.1 OWASP ZAP (NFR-SEC-01)

Pemindaian otomatis pada instance uji (Apache + MariaDB terpisah), 28 November 2026. Rincian: [hasil-uji/nonfungsional/LAPORAN_UJI_NONFUNGSIONAL.md](hasil-uji/nonfungsional/LAPORAN_UJI_NONFUNGSIONAL.md) bagian 4.

| Scan | High | Medium | Low | Info | Cakupan |
|---|---:|---:|---:|---:|---|
| A — tanpa login | 0 | 2 | 5 | 5 | 10 URL, active scan selesai |
| B — sesi Guru | 1 | 3 | 8 | 3 | 242 URL, active scan dibatasi 20 menit |
| Retest A — tanpa login (setelah perbaikan) | 0 | 3* | 4 | 5 | spider + pasif + aktif, server PHP bawaan port 8123 |
| Retest B — sesi Guru, pasif | 0 | 3* | 4 | 2 | spider + pasif (tanpa active scan) |

\* Pada retest, Medium hanya tersisa `'unsafe-inline'` pada CSP (TD-09) dan CSP pada `/sitemap.xml` (404). Kasus 404 dan 419 sudah ditutup setelah retest: `SecurityHeaders` dipindah ke middleware global dan diverifikasi dengan curl serta test `test_error_pages_also_carry_security_headers`. Laporan: [hasil-uji/nonfungsional/zap-retest/](hasil-uji/nonfungsional/zap-retest/).

| Risiko | Temuan | Penilaian | Tindakan | Status |
|---|---|---|---|---|
| High | SQL Injection (SQLite, time-based) pada `cancel_reason` | **False positive**: basis data MariaDB, selisih waktu 55 → 62 ms hanya derau, query lewat Eloquent dengan parameter terikat | Tidak perlu perubahan kode; tidak muncul lagi pada retest | Closed |
| Medium | Content-Security-Policy tidak diset | Relevan | Middleware `SecurityHeaders` (D-14), kini global sehingga halaman 404/419 ikut terlindungi | Closed |
| Medium | CSP mengizinkan `'unsafe-inline'` (muncul setelah CSP dipasang) | Relevan, risiko sisa | Pindahkan skrip/handler inline ke berkas JS lalu pakai nonce (TD-09) | Open (utang teknis) |
| Medium | Header anti-clickjacking tidak ada | Relevan | `X-Frame-Options: SAMEORIGIN` + CSP `frame-ancestors 'self'` (D-14); tidak muncul lagi pada retest | Closed |
| Medium | Subresource Integrity tidak ada pada FullCalendar | Relevan | Atribut `integrity` + `crossorigin`; sekaligus memperbaiki URL locale 404 (D-13); tidak muncul lagi pada retest | Closed |
| Low | X-Content-Type-Options tidak ada | Relevan | Respons dinamis: `nosniff` (D-14). Berkas statis (`build/`, `image/`, `robots.txt`) tidak melewati Laravel: header dipasang di `public/.htaccess` dan diverifikasi pada Apache ([apache-static-headers.txt](hasil-uji/nonfungsional/zap-retest/apache-static-headers.txt)). Server PHP bawaan (`artisan serve`) tidak membaca `.htaccess`, sehingga ZAP di port 8123 tetap melaporkannya | Closed (Apache) |
| Low | Versi PHP bocor (`X-Powered-By`) | Relevan | Dihapus di `SecurityHeaders` dan `public/.htaccess`; terverifikasi pada [dynamic-headers.txt](hasil-uji/nonfungsional/zap-retest/dynamic-headers.txt) | Closed |
| Low | Versi Apache pada header `Server` | Konfigurasi server | `ServerTokens Prod` di `httpd.conf` bila dipasang di jaringan | Open (konfigurasi server) |
| Low | Cookie `XSRF-TOKEN` tanpa HttpOnly | Disengaja oleh Laravel (dibaca JavaScript); `laravel-session` sudah HttpOnly | — | Diterima |
| Low | Big Redirect Detected | Badan respons redirect Laravel hanya memuat URL tujuan, tanpa data sensitif | — | Diterima (false positive) |
| — | HTTP 500 saat null byte pada kolom jam | **Bug nyata** (D-12) | Middleware `RejectNullBytes` → HTTP 400; diverifikasi `InputHardeningTest` | Closed |
| — | HTTP 500 sesekali saat kompilasi view bersamaan di Windows | Lingkungan | `php artisan view:cache` saat deploy | Diterima |

### 4.2 Audit dependensi (NFR-SEC-02)

| Alat | Sebelum | Sesudah pembaruan |
|---|---|---|
| `composer audit` | 59 advisory pada 12 paket (1 critical `laravel/framework`, beberapa high pada `league/commonmark`, `guzzlehttp/guzzle`, `symfony/*`) | 0 |
| `npm audit` | 0 produksi, 10 pengembangan (2 critical, 7 high, 1 low) | 0 |

Pembaruan dilakukan dalam rentang versi yang sama (Laravel 12.58.0 → 12.74.0) dengan platform Composer dikunci ke PHP 8.2; regresi penuh dijalankan ulang setelahnya. Bukti: `docs/hasil-uji/statis/`.

## 5. Pemantauan Berkelanjutan (Pendekatan CAATT)

Alur: data (jejak audit, log, hasil CI) → validasi → analisis → evaluasi risiko → laporan & tindak lanjut.

| Kegiatan | Frekuensi | Pelaksana | Pemicu tindak lanjut |
|---|---|---|---|
| Tinjau Jejak Audit: filter "Login gagal" | Mingguan | Admin | > 5 kegagalan untuk satu akun dalam sehari → hubungi pemilik akun, ganti password |
| Tinjau "Data pribadi pengguna dihapus" & "Pengguna dinonaktifkan" | Bulanan | Admin + Kepsek | Penghapusan tanpa permintaan tertulis |
| `composer audit` & `npm audit` | Setiap push (CI) + bulanan | Pengembang | Advisory Critical/High → pembaruan dependensi (pemeliharaan korektif) |
| Uji regresi otomatis | Setiap push (CI) | Pengembang | Test gagal → prosedur troubleshooting 6 tahap (PEMELIHARAAN.md Bagian 8) |

## 6. Kepatuhan

| Regulasi / standar | Relevansi | Status |
|---|---|---|
| UU No. 27/2022 tentang Pelindungan Data Pribadi | Data nama & email pegawai, nama siswa | Hak penghapusan untuk akun pengguna sudah ada (FR-76); `nama_siswa` dan retensi IP masih utang teknis (TD-03, TD-04) |
| PCI DSS, HIPAA | Tidak memproses pembayaran atau data kesehatan | Tidak berlaku |
| GDPR | Tidak melayani subjek data Uni Eropa | Tidak berlaku; prinsipnya sejalan dengan UU PDP |

## 7. Checklist Sebelum Dibuka di Jaringan Sekolah

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` baru.
- [ ] HTTPS (sertifikat sekolah) dan `SESSION_SECURE_COOKIE=true`.
- [ ] Ganti password semua akun demo; isi `SEED_USER_PASSWORD` bila seeder dipakai.
- [ ] Header keamanan di web server (CSP, X-Frame-Options, X-Content-Type-Options) sesuai temuan ZAP.
- [ ] `composer audit` bersih dari Critical/High.
- [ ] Jadwal tinjauan Jejak Audit (Bagian 5) disepakati.
