# Laporan Pengujian Non-Fungsional — MBS Booking

Mengacu pada bahan Pertemuan 3 (Skenario Pengujian Non-Fungsional): template skenario NFR, format threshold
"Sistem harus [Aksi] dalam waktu [Batas] untuk [Persentil] saat [Kondisi]", load profile ramp-up → peak →
ramp-down, stress test, serta uji keamanan dengan OWASP ZAP. Tanggal pelaksanaan: 28 November 2026.

## 1. Lingkungan uji (aktual)

| Komponen | Detail |
|---|---|
| Mesin | Windows 11 Pro, AMD Ryzen 3 3250U (2 core / 4 thread), RAM 14 GB. Server, generator beban, dan aplikasi lain berjalan di **mesin yang sama** |
| Web server | Apache 2.4.58 (XAMPP, Apache Lounge VS17), mpm_winnt `ThreadsPerChild 150`, KeepAlive On (5 dtk), konfigurasi terpisah port **8124** (`tests/performance/httpd-perf.conf.template`) |
| PHP | 8.5.6 ZTS, `php8apache2_4.dll` (mod_php), OPcache bawaan, `memory_limit 128M` |
| Aplikasi | Laravel 12.58.0, `APP_ENV=local`, `APP_DEBUG=false`, session/cache `file`, queue `sync`, storage diarahkan ke folder kerja lewat `LARAVEL_STORAGE_PATH` (tanpa `.env`) |
| Database | MariaDB 10.4.32 (XAMPP) instance terpisah, datadir baru, port **3307**, `innodb_buffer_pool_size=256M`, DB `mbs_booking_perf` |
| Data | `migrate:fresh --seed` (7 akun, 8 aset) + 600 peminjaman sintetis (`tests/performance/seed-perf-data.sql`) |
| Load generator | Apache JMeter 5.6.3 non-GUI, Eclipse Temurin JDK 21.0.13.1 (portabel), heap 1–2 GB |
| Security scanner | OWASP ZAP 2.17.0 (paket Crossplatform), mode `-cmd` + Automation Framework |
| Monitor resource | `tests/performance/monitor-resources.ps1` (sampling ±2–3 dtk) |

**Baseline sebelum uji:** CPU sistem sudah 45–75% terpakai oleh proses lain (Windows Defender, browser, aplikasi
Orca, server PHP lain di port 8000, agen lain yang menjalankan test) dan RAM tersedia hanya ±3 GB. Akibatnya
angka di bawah adalah **batas bawah** (pesimistis) dibanding server khusus; variasi antar-run cukup besar.

Catatan kolom CPU: `sys_cpu_pct` memakai counter *% Processor Utility* (bisa >100% karena boost frekuensi).
CPU per proses dinormalisasi ke 4 logical core (100% = semua core penuh).

## 2. Skenario dan hasil kinerja (JMeter)

Alur per iterasi VU (sesi baru tiap iterasi, cookie dibersihkan): `GET /login` → ekstrak `_token` (Regex
Extractor) → `POST /login` (akun guru/staf dari CSV, Cookie Manager) → `GET /dashboard` → `GET /peminjamans`
→ `GET /peminjamans/create` → `POST /logout`. Think time 1–3 dtk (Uniform Random Timer). Semua request memakai
assertion (kode HTTP + pola isi/`Location`), redirect tidak diikuti otomatis sehingga sesi kedaluwarsa atau
CSRF gagal langsung terhitung error. Thread group kecil terpisah (1 VU, satu pengajuan per ±20 dtk) mengirim
`POST /peminjamans` sungguhan (aset 1–7, tanggal 3–62 hari ke depan).

Load profile diimplementasikan dengan 5 thread group: semua ramp-up linear bersama, lalu tiap grup berhenti
bergiliran sehingga ramp-down turun 20% per tahap.

### NFR-PERF-01 — Load test beban normal

| Atribut | Isi |
|---|---|
| ID & Judul | NFR-PERF-01 — Waktu respons alur login → dashboard → daftar/form peminjaman pada beban normal |
| Pre-condition | DB_State: hasil seeder + 600 peminjaman sintetis, tidak ada sesi aktif. Server_Env: Apache+mod_php 8.5 port 8124, MariaDB port 3307, mesin tunggal (lihat §1) |
| Action_Flow | GET /login → POST /login → GET /dashboard → GET /peminjamans → GET /peminjamans/create → POST /logout (+ 1 VU pengaju booking) |
| Parameter Beban | 25 VU (+1 VU booking); ramp-up 60 dtk → hold 120 dtk → ramp-down 60 dtk (5 tahap); think time 1–3 dtk; durasi total ±240 dtk |
| Load profile | 0→25 VU (0–60 dtk), 25 VU (60–180 dtk), 25→0 VU bertahap −5 VU/15 dtk (180–240 dtk) |
| Expected Result | Sistem harus menyelesaikan setiap request halaman dalam waktu < 2 dtk untuk persentil ke-95 saat 25 pengguna aktif bersamaan; error rate < 1% |
| Actual Result | Seluruh run: p95 **1.729 ms**, error **0%**, 2.599 sampel, 10,8 req/s. Fase puncak saja (60–180 dtk): p95 **2.017 ms**, 13,9 req/s. Per label: `POST /login` p95 2.657 ms dan `GET /login` p95 2.075 ms melampaui 2 dtk |
| Status | **LULUS bersyarat (marginal).** Lulus bila diukur atas seluruh run, tetapi p95 fase puncak melebihi batas 17 ms dan transaksi login melebihi 2 dtk |

Hasil per request (seluruh run):

| Label | Sampel | Avg | Median | p90 | p95 | p99 | Max | Throughput (req/s) | Error % |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| 01 GET /login | 442 | 448 | 129 | 1414 | 2075 | 3311 | 3586 | 1.84 | 0.00 |
| 02 POST /login | 437 | 1188 | 957 | 2393 | 2657 | 3360 | 5045 | 1.82 | 0.00 |
| 03 GET /dashboard | 436 | 567 | 447 | 1058 | 1230 | 1976 | 3308 | 1.81 | 0.00 |
| 04 GET /peminjamans | 431 | 195 | 137 | 388 | 489 | 1016 | 1304 | 1.79 | 0.00 |
| 05 GET /peminjamans/create | 418 | 193 | 125 | 369 | 526 | 1333 | 1881 | 1.74 | 0.00 |
| 06 POST /logout | 417 | 146 | 97 | 292 | 405 | 920 | 1122 | 1.74 | 0.00 |
| B3 GET /peminjamans/create (VU booking) | 8 | 822 | 190 | 2755 | 2755 | 2755 | 2755 | 0.03 | 0.00 |
| B4 POST /peminjamans (ajukan booking) | 8 | 363 | 286 | 884 | 884 | 884 | 884 | 0.03 | 0.00 |
| **TOTAL** | 2599 | 462 | 216 | 1170 | 1729 | 2764 | 5045 | 10.82 | 0.00 |

Resource (rata-rata/maks): CPU sistem 97% / 109%; httpd (pekerja) 35% / 65% (≈1,4 core), private 160 MB;
mysqld 1,4% / 4%, ±593 MB (sebagian besar buffer pool yang dialokasikan di awal); JMeter < 3% rata-rata.

Laporan dashboard: `jmeter-nfr-perf-01-load-25vu/index.html`.

### NFR-PERF-02 — Stress test

| Tujuan | Target Metrik | Input Beban | Titik Pengamatan | Kriteria Gagal |
|---|---|---|---|---|
| Menemukan titik patah dan perilaku degradasi/pemulihan | p95, error %, throughput, CPU/RAM httpd & mysqld | 25 → 50 → 100 VU (tiap tahap: ramp-up 60 dtk, hold 120 dtk, ramp-down 30 dtk), lalu 10 VU selama 80 dtk untuk pemulihan | Fase hold tiap tahap, log akses Apache (`%D` = waktu proses di server), monitor resource | p95 > 2 dtk atau error ≥ 1% atau timeout (30 dtk) / crash proses |

| Tahap | Sampel | Throughput (req/s) | Avg | Median | p90 | p95 | p99 | Max | Error % | CPU httpd avg | Status |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---|
| 25 VU (NFR-PERF-01) | 2.599 | 10,8 | 462 | 216 | 1.170 | 1.729 | 2.764 | 5.045 | 0,00 | 35% | Marginal |
| 50 VU | 2.784 | 13,2 | 1.708 | 803 | 4.626 | 5.357 | 8.342 | 13.103 | 0,00 | 46% | **Gagal** (p95) |
| 100 VU | 2.845 | 13,5 | 4.632 | 1.358 | 16.823 | 23.792 | 27.926 | 30.046 | **3,41** | 49% | **Gagal** (p95 + error) |
| Pemulihan 10 VU | 550 | 6,1 | 275 | 114 | 673 | 962 | 2.320 | 2.776 | 0,00 | 19% | Pulih |

Fase hold saja: 50 VU p95 5.721 ms (15,2 req/s); 100 VU p95 23.828 ms, error 4,38% (15,4 req/s).

Detail 100 VU per label: `GET /login` avg 15.921 ms, p95 28.179 ms, 16 timeout 30 dtk; `POST /login` p95 8.938 ms;
`GET /dashboard` p95 3.163 ms; halaman lain p95 1,0–1,4 dtk. Error 100 VU **bukan error aplikasi (5xx)**:
16 `SocketTimeoutException` pada `GET /login`, lalu berantai menjadi `419` (CSRF token kosong) pada
`POST /login`/`POST /logout` dan `302` ke `/login` pada halaman ber-auth. Tidak ada respons 500.

**Titik patah:** throughput jenuh di ±13–15 req/s mulai 50 VU (naik VU tidak menambah throughput, hanya
menambah antrean). Threshold p95 2 dtk sudah terlampaui di antara 25 dan 50 VU; error pertama muncul di 100 VU.

**Degradasi:** *graceful* — tidak ada crash proses httpd/mysqld, tidak ada HTTP 5xx; yang terjadi antrean
dan timeout. **Pemulihan:** segera setelah beban turun ke 10 VU, p95 kembali 962 ms dengan 0% error. Memori
privat httpd naik dari ±160 MB (25 VU) ke ±415–437 MB (100 VU) dan tetap di level itu (memori thread PHP
yang sudah dialokasikan tidak dikembalikan ke OS), tidak tumbuh lagi.

### NFR-PERF-03 — Soak singkat

| Atribut | Isi |
|---|---|
| ID & Judul | NFR-PERF-03 — Stabilitas 10 menit pada beban normal |
| Pre-condition | Sama dengan NFR-PERF-01, server tidak di-restart setelah stress test |
| Parameter Beban | 20 VU (+1 VU booking tiap ±60 dtk), ramp-up 30 dtk, hold 600 dtk, tanpa ramp-down, think time 1–3 dtk |
| Expected Result | Tidak ada tren kenaikan memori httpd/mysqld (> 10%) dan error rate < 1% selama 10 menit; p95 < 2 dtk |
| Actual Result | 6.180 sampel, 9,8 req/s, error **0%**; p95 total 2.614 ms (avg 677 ms). Memori: httpd private 412–429 MB (datar), mysqld 592–595 MB (datar) |
| Status | Stabilitas/memori: **LULUS** (tidak ada kebocoran). Waktu respons: **GAGAL** p95 (lonjakan menit 7–9) |

Tren per menit:

| Menit | Sampel | Avg (ms) | p95 (ms) | Error % |
|---:|---:|---:|---:|---:|
| 1 | 559 | 458 | 1682 | 0.00 |
| 2 | 676 | 441 | 1665 | 0.00 |
| 3 | 665 | 459 | 1651 | 0.00 |
| 4 | 640 | 558 | 1892 | 0.00 |
| 5 | 724 | 347 | 1237 | 0.00 |
| 6 | 665 | 477 | 1810 | 0.00 |
| 7 | 535 | 877 | 3065 | 0.00 |
| 8 | 411 | 1648 | 4335 | 0.00 |
| 9 | 464 | 1228 | 3451 | 0.00 |
| 10 | 557 | 837 | 2780 | 0.00 |
| 11 | 284 | 756 | 2256 | 0.00 |

Pada menit 7–9 CPU httpd justru **turun** (44% → 30–34%) sementara CPU sistem tetap ±100% dan RAM tersedia
turun ke ±2,4 GB: proses lain di mesin merebut CPU. Lonjakan ini lebih mungkin gangguan lingkungan daripada
degradasi aplikasi (memori dan error tetap datar), tetapi tetap dicatat sebagai hasil apa adanya.

## 3. Analisis bottleneck

1. **CPU-bound di PHP, bukan database.** mysqld hanya 1–5% CPU di semua tahap; httpd memakai 35–49% dari total
   CPU, sisanya habis oleh proses lain. Query tidak menjadi hambatan pada volume data uji (±650 peminjaman).
2. **`POST /login` (bcrypt cost 12) paling mahal.** Satu `password_verify` diukur ±540 ms CPU di mesin ini
   (`$2y$12$`). Karena setiap iterasi login ulang, ±1,8 login/dtk pada 25 VU sudah memakan ±1 core. Ini
   konsekuensi desain keamanan yang benar (cost 12 adalah default Laravel); skenario nyata (login sekali per
   hari) akan jauh lebih ringan.
3. **`GET /dashboard` paling berat di antara halaman** (avg 0,57 dtk pada 25 VU, 66 KB HTML) — agregasi data
   dashboard; kandidat cache bila data bertambah besar.
4. **Antrean koneksi Apache pada beban tinggi.** Log akses (`%D`) menunjukkan `GET /login` hanya diproses
   ±240–340 ms di server, sedangkan JMeter mengukur 3–16 dtk (50–100 VU). Selisihnya adalah waktu tunggu
   sebelum diterima worker: mpm_winnt hanya punya 150 thread, KeepAlive 5 dtk menahan thread untuk koneksi
   idle, dan tiap iterasi membuka koneksi baru (state HTTP direset). Request pertama tiap iterasi (`GET /login`)
   yang paling menderita, hingga timeout 30 dtk pada 100 VU.

Rekomendasi: (a) uji ulang di server terpisah tanpa beban lain; (b) di produksi gunakan PHP-FPM/OPcache
preload dengan Nginx atau naikkan `ThreadsPerChild` dan turunkan `KeepAliveTimeout` (mis. 2 dtk);
(c) `SESSION_DRIVER`/`CACHE_STORE` redis atau database untuk mengurangi I/O file (Defender ikut memindai file
sesi); (d) cache ringkasan dashboard; (e) pertahankan bcrypt cost 12, tetapi rencanakan kapasitas login massal
(mis. jam masuk sekolah) secara terpisah.

## 4. NFR-SEC-01 — OWASP ZAP

| Atribut | Isi |
|---|---|
| ID & Judul | NFR-SEC-01 — Pemindaian kerentanan otomatis (OWASP ZAP) pada instance uji |
| Pre-condition | Instance uji §1 (port 8124, DB uji). Bagian B memakai sesi login guru (`rizal@mbs.sch.id`) yang disuntikkan sebagai header `Cookie` (Replacer); `/logout`, `/login`, `/profil/password` dikecualikan agar sesi tidak putus |
| Action_Flow | A: spider (dari `/login`) → passive scan → active scan (kebijakan default, ≤2 mnt/aturan, ≤15 mnt) → laporan. B: cek `/dashboard`=200 → spider → passive → active (≤20 mnt) → cek `/dashboard`=200 → laporan |
| Expected Result | Tidak ada alert High; alert Medium hanya yang terkait konfigurasi header dan punya rencana mitigasi |
| Actual Result | A (tamu): 0 High, 2 Medium, 5 Low, 5 Info (10 URL, active scan selesai 2 mnt 46 dtk). B (guru): 1 High, 3 Medium, 8 Low, 3 Info (242 URL; active scan **terpotong batas 20 mnt**). Sesi tetap valid sebelum & sesudah scan |
| Status | **LULUS bersyarat** — satu-satunya High terverifikasi *false positive*; Medium berupa header keamanan yang belum dipasang (perlu ditindaklanjuti sebelum produksi) |

Laporan: `zap/zap-nfr-sec-01a-guest.html|json`, `zap/zap-nfr-sec-01b-guru.html|json`.

### Penilaian alert High/Medium

| Risk | Alert | Lokasi | Penilaian |
|---|---|---|---|
| High | SQL Injection – SQLite (Time Based), confidence Medium | `POST /peminjamans/{id}/cancel`, param `cancel_reason` | **False positive.** Database adalah MariaDB (fungsi `randomblob` SQLite tidak ada); selisih waktu yang dilaporkan hanya 55 → 57 → 62 ms (derau, mesin sedang sibuk); kode memakai Eloquent `update()` dengan parameter binding dan tidak ada `DB::raw`/`whereRaw` di `app/`; payload tidak tersimpan/terjalankan |
| Medium | Content Security Policy (CSP) Header Not Set | semua halaman | **Relevan (hardening).** Belum ada header CSP. Tambahkan via middleware atau server (mulai dari `Content-Security-Policy-Report-Only`) |
| Medium | Missing Anti-clickjacking Header | semua halaman | **Relevan.** Tidak ada `X-Frame-Options`/`frame-ancestors`; tambahkan `X-Frame-Options: DENY` atau CSP `frame-ancestors 'none'` |
| Medium | Sub Resource Integrity Attribute Missing | `/dashboard` (FullCalendar dari cdn.jsdelivr.net) | **Relevan.** Skrip CDN tanpa atribut `integrity`/`crossorigin`; tambahkan SRI atau bundel lewat Vite |

### Low / Informational (ringkas)

| Alert | Penilaian |
|---|---|
| Server Leaks Version via `Server` / `X-Powered-By` | Konfigurasi server (lokal XAMPP). Produksi: `ServerTokens Prod`, `expose_php=Off` |
| X-Content-Type-Options Header Missing | Relevan, mudah: `X-Content-Type-Options: nosniff` |
| Cookie No HttpOnly Flag (`XSRF-TOKEN`) | **By design** Laravel (cookie ini memang dibaca JavaScript/axios); `laravel-session` sudah HttpOnly |
| Cross-Domain JavaScript Source File Inclusion | Terkait temuan SRI di atas (FullCalendar via CDN) |
| Application Error Disclosure / Debug Error Messages | Hanya halaman generik "500 Internal Server Error" (APP_DEBUG=false, tanpa stack trace). Tetapi menandai 4 respons 500 nyata — lihat di bawah |
| Big Redirect Detected | False positive: badan respons redirect bawaan Symfony ("Redirecting to …") |
| Info: Authentication/Session Management identified, Modern Web App, Suspicious Comments (kata `user` di bundle JS), User Agent Fuzzer, User Controllable HTML Attribute (`page`) | Informasi; parameter `page` disanitasi oleh paginator Laravel |

### Respons 500 yang ditemukan selama active scan (dari log Laravel)

1. `POST /peminjamans` dengan *null byte* pada field jam (`date_format:H:i`) → `ValueError: DateTime::createFromFormat(): Argument #2 must not contain any null bytes` (2 kali). **Bug kecil nyata (robustness):** input jahat menghasilkan 500, seharusnya 422. Tidak membuka data, tetapi layak ditangani (mis. tolak null byte sebelum validasi tanggal).
2. `GET /peminjamans/{id}` → `rename(...views\*.tmp → *.php): Access is denied` (2 respons 500; 2 entri log serupa saat awal stress 100 VU tidak berujung 500 di log akses). **Terkait lingkungan Windows**: kompilasi view Blade bersamaan oleh banyak thread mod_php di folder view-cache yang baru kosong. Mitigasi: `php artisan view:cache` saat deploy.

### Tindak lanjut dan retest (28 November 2026, 14:23–14:30)

Perbaikan: D-12 (`RejectNullBytes`, null byte → HTTP 400), D-13/SRI (atribut `integrity` FullCalendar + URL locale yang benar), D-14 (`SecurityHeaders`). Retest dijalankan pada instance uji port 8123 (server PHP bawaan, SQLite) dengan rencana yang sama untuk scan A dan rencana pasif untuk sesi Guru (`tests/security/zap-plan-retest-passive-auth.yaml`). Laporan: `zap-retest/`.

| Alert awal | Retest A | Retest B (Guru, pasif) | Status |
|---|---|---|---|
| SQL Injection (High, false positive) | — | tidak muncul | Closed |
| CSP Header Not Set | hanya `/sitemap.xml` (404) dan `POST /login` (419) | hanya `/sitemap.xml` | Closed setelah `SecurityHeaders` dijadikan middleware global (bukti `zap-retest/dynamic-headers.txt`, test `test_error_pages_also_carry_security_headers`) |
| Missing Anti-clickjacking Header | tidak muncul | tidak muncul | Closed |
| Sub Resource Integrity Attribute Missing | tidak muncul | tidak muncul | Closed |
| X-Content-Type-Options Missing | hanya berkas statis | hanya berkas statis | Closed untuk Apache lewat `public/.htaccess` (bukti `zap-retest/apache-static-headers.txt`); server PHP bawaan tidak membaca `.htaccess` |
| X-Powered-By | 4 URL | 5 URL | Closed: header dihapus (bukti `dynamic-headers.txt`) |
| HTTP 500 null byte (D-12) | tidak ada 500 baru di log | — | Closed |
| **Baru:** CSP `script-src`/`style-src` `'unsafe-inline'` | 2 URL | 5 URL | Open sebagai risiko sisa (TD-09); efek samping wajar dari CSP yang baru dipasang |

Ringkasan retest: tidak ada High; Medium yang tersisa hanya `'unsafe-inline'`; Low yang tersisa diterima (cookie `XSRF-TOKEN` memang dibaca JavaScript, "Big Redirect" berisi URL tujuan saja) atau konfigurasi server (`ServerTokens Prod`).

## 5. Ringkasan status

| ID | Skenario | Status |
|---|---|---|
| NFR-PERF-01 | Load 25 VU | Lulus bersyarat (p95 1,73 dtk seluruh run; fase puncak 2,02 dtk; error 0%) |
| NFR-PERF-02 | Stress 25→50→100 VU | Titik patah antara 25–50 VU (p95), error 3,4% di 100 VU; degradasi graceful, pulih penuh |
| NFR-PERF-03 | Soak 10 menit 20 VU | Memori/error stabil (lulus); p95 2,61 dtk (gagal, dipengaruhi gangguan CPU menit 7–9) |
| NFR-SEC-01 | OWASP ZAP | Lulus setelah retest: 0 High; header/SRI dan bug 500 sudah Closed; risiko sisa `'unsafe-inline'` pada CSP (TD-09) |

## 6. Keterbatasan

- Server, JMeter, ZAP, dan aplikasi lain berbagi satu laptop 2 core/4 thread yang sudah 45–75% sibuk sebelum
  uji; angka bukan representasi server produksi dan variasinya besar antar-run.
- Setiap iterasi JMeter login ulang (bcrypt) sehingga lebih berat dari pola penggunaan nyata.
- Monitor resource memakai sampling ±2–3 dtk; sampel pertama tiap run bisa berlebih (artefak delta awal).
- Uji stres 50 VU dijalankan dua kali karena sampling resource run pertama gagal; angka yang dilaporkan
  dari run kedua (run pertama: p95 4.651 ms, 0% error, konsisten).
- Active scan sesi guru terpotong pada batas 20 menit; area admin/kepsek tidak dipindai (sengaja, agar
  scan tidak menghapus data/akun). ZAP mode `-cmd` tetap membuka proxy lokal; dipaksa ke port acak (port 0).
- Kode aplikasi sedang diubah proses lain selama sesi uji (beberapa file `app/` berubah pukul 12:49–12:51,
  sebelum run resmi NFR-PERF-01 pukul 12:52, dan `StorePeminjamanRequest.php` pukul 13:25 saat soak test).
  Hasil mencerminkan kode pada saat masing-masing run.
- Sampling resource tersimpan di `resource/res-*.csv`.
- Data uji: 600 peminjaman sintetis dibuat dengan SQL langsung (status acak, tidak melalui aturan SAW).
