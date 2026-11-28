# Strategi dan Otomatisasi Pengujian — MBS Booking

> 28 November 2026 · pasangan: [Laporan Pengujian](Laporan_Pengujian_MBS_Booking.docx), [SRS](SRS.md), [PEMELIHARAAN.md](PEMELIHARAAN.md), [pengujian/EKSPLORASI.md](pengujian/EKSPLORASI.md), [hasil-uji/](hasil-uji/)

Pengujian MBS Booking disusun berlapis sesuai piramida otomatisasi: logika keputusan (SAW, lead time, aturan status) diuji paling banyak di lapis unit, alur aplikasi di lapis service/HTTP, dan hanya alur pengguna kritis di lapis E2E. Semua lapis berjalan otomatis di pipeline CI.

## 1. Piramida Otomatisasi dan Kuadran Agile

| Lapis piramida | Alat | Jumlah | Isi utama | Kuadran Agile |
|---|---|---|---|---|
| Unit | PHPUnit | 61 test | SAW (data-driven CSV, pairwise, sifat dominasi/monotonisitas), BVA lead time, aturan status & peran | Q1 (teknologi, mendukung tim) |
| Service / feature | PHPUnit (`RefreshDatabase`, HTTP test) | 47 test | Konflik & Hak Veto, notifikasi, validasi, otorisasi, jejak audit, anonimisasi, CRUD | Q1–Q2 |
| HTTP / "API" | Postman + Newman | 43 request, 188 assertion | Smoke, autentikasi, otorisasi, chaining tiket, validasi negatif, ekspor CSV | Q2 (bisnis, mendukung tim) |
| E2E / UI | Playwright (Python, POM) | 45 butir × 3 browser | Alur pengguna per peran, tampilan responsif | Q2–Q3 |
| Eksplorasi & kegunaan | Manual berbasis charter | 2 sesi | Tata letak, pesan, kompatibilitas | Q3 (bisnis, mengkritik produk) |
| Non-fungsional | JMeter, OWASP ZAP | 5 skenario kinerja + 1 pemindaian | Beban, stress, soak, keamanan | Q4 (teknologi, mengkritik produk) |

Bentuk ini menghindari antipola *ice cream cone*: sebelum siklus ini hanya ada 6 test PHPUnit sementara skenario black-box ditulis manual.

## 2. Kelayakan Otomatisasi

| Kriteria (materi P4) | Diotomatisasi | Tetap manual |
|---|---|---|
| Volume tinggi & berulang | Regresi SAW/konflik setiap perubahan kode; 45 butir E2E | — |
| Kritis bagi bisnis | Keputusan prioritas, Hak Veto, otorisasi peran | — |
| Hasil deterministik | Skor SAW, status tiket, kode HTTP | — |
| Butuh penilaian manusia | — | Kenyamanan tampilan, kejelasan bahasa, eksplorasi kasus tak terduga (EXP-01, EXP-02) |
| Bergantung pihak luar | — | Pengiriman email melalui SMTP (belum dikonfigurasi) |

## 3. Matriks Pemilihan Tools

| Kebutuhan | Dipilih | Alternatif | Alasan |
|---|---|---|---|
| Unit & feature | PHPUnit 11 | Pest | Bawaan Laravel, mendukung `DataProvider` dan coverage Xdebug |
| E2E browser | Playwright (Python) | Cypress, Selenium | Satu API untuk Chromium/Firefox/WebKit, auto-wait, unduhan file; Cypress tidak mendukung WebKit secara penuh |
| HTTP / API | Postman + Newman | REST-assured | Koleksi bisa dibuka di GUI dan dijalankan di CI; disebut di materi P5 |
| Kinerja | Apache JMeter 5.6 | k6, Locust | Disebut di materi P3/P4; mendukung ekstraksi CSRF dan laporan HTML |
| Keamanan | OWASP ZAP | Burp Suite | Gratis, mendukung pemindaian otomatis; disebut di materi P3 |
| Analisis statis | PHPStan + Larastan | SonarQube | Paham konvensi Laravel, berjalan lokal & di CI tanpa server |
| CI | GitHub Actions | Jenkins | Repositori sudah di GitHub, tanpa server tambahan |

## 4. Arsitektur Framework Otomatisasi

- **Page Object Model** — `tests/e2e/pages/` memisahkan selektor (`LoginPage`, `BookingFormPage`, `TicketPage`, `AssetsPage`, `UsersPage`, `SawSettingsPage`, `NotificationsPage`, `ProfilePage`) dari logika uji di `tests/e2e/blackbox.py`.
- **Data-driven** — akun dan kasus login dari `tests/e2e/data/*.csv`; kasus SAW dari `tests/Unit/data/saw_cases.csv`. Kasus baru cukup ditambah sebagai baris CSV.
- **Konfigurasi lingkungan** — `BASE_URL`, `BROWSER`, `SUITE` (full/smoke), `HEADLESS`; Postman memakai environment `{{base_url}}`. Tidak ada URL yang ditulis langsung di skrip.
- **Independensi** — basis data di-reset (`migrate:fresh --seed`) sebelum setiap browser; test PHPUnit memakai `RefreshDatabase`.
- **Smoke suite** — `SUITE=smoke` menjalankan 6 butir alur kritis untuk regresi cepat.
- **Siklus hidup otomatisasi (TASLC)** — analisis kelayakan (Bagian 2) → desain framework (POM) → pengembangan skrip → eksekusi di CI → pemeliharaan skrip (perbaikan selektor, `settle()` untuk flaky test).

## 5. Pipeline CI

`.github/workflows/tests.yml` berjalan pada setiap push dan pull request:

1. `composer audit` → PHPStan level 6 → PHPUnit + coverage (laporan JUnit & Clover sebagai artefak).
2. Aplikasi dijalankan dengan SQLite → Newman (koleksi Postman) → reset basis data → Playwright di Chromium dan Firefox (matrix). Tangkapan layar dan `results.json` diunggah sebagai artefak.

## 6. Teknik Desain Test Case

| Teknik | Penerapan |
|---|---|
| Equivalence partitioning | Login valid/tidak valid, peran berhak/tidak, aset tersedia/maintenance |
| Boundary value analysis | Lead time 2/3/4 dan 6/7/8 hari (`LeadTimeBoundaryTest`), percobaan login ke-5/ke-6, password 7/8 karakter, jam mulai terhadap jam sekarang |
| Decision table | Keputusan konflik (ada konflik × tiket Hak Veto × skor SAW), aturan peminjaman siswa |
| State transition | Status tiket pending → approved/rejected → canceled; notifikasi belum dibaca → dibaca; akun aktif → nonaktif → anonim |
| Combinatorial (pairwise) | 12 kombinasi all-pairs C1×C2×C3 menggantikan 36 kombinasi penuh (`SawPairwiseTest`) |
| Use case / transaction flow | Alur Staf mengajukan → Guru menggeser → Staf menerima notifikasi (TC-04-01, TC-07) |
| BDD (Given-When-Then) | `docs/pengujian/bdd/*.feature`, dipetakan ke test otomatis |
| Exploratory berbasis charter | `docs/pengujian/EKSPLORASI.md` |

Format test case black-box mengikuti kolom materi P2/P7: ID, tujuan, prasyarat, langkah, data uji, hasil yang diharapkan, hasil aktual, pasca-kondisi, status (Pass/Fail/Blocked), dan bukti (tangkapan layar).

## 7. Pengujian Non-Fungsional

Skenario NFR-PERF-01 (load), NFR-PERF-02 (stress & pemulihan), NFR-PERF-03 (soak), dan NFR-SEC-01 (OWASP ZAP) beserta hasilnya ada di [hasil-uji/nonfungsional/LAPORAN_UJI_NONFUNGSIONAL.md](hasil-uji/nonfungsional/LAPORAN_UJI_NONFUNGSIONAL.md). Skrip JMeter ada di `tests/performance/`.

## 8. Diagnosis Kegagalan

Kegagalan selalu didiagnosis dulu: bug aplikasi, kesalahan skrip (*false positive*), atau masalah lingkungan.

| Gejala | Diagnosis | Tindakan |
|---|---|---|
| Pesan "Email atau password salah" terbaca kosong (TC-01-04/05, TC-09-04) padahal terlihat di tangkapan layar | Kesalahan skrip: selektor kelas CSS salah (`text-red-500` vs `text-rose-500`) | Selektor diperbaiki, eksekusi ulang dari basis data bersih |
| Form tidak terkirim, sesi hilang saat pengujian | Kesalahan skrip: tombol submit pertama ternyata tombol Logout di sidebar | Selektor dipersempit ke `main form` |
| Newman: 419 saat logout | Kesalahan skrip: token CSRF berganti setelah login | Ambil token baru dari halaman terautentikasi |
| Newman: `URL is not defined` | Kesalahan skrip: sandbox Postman tidak punya kelas `URL` | Helper `pathOf()` |
| Firefox: *timeout* `networkidle` (TC-13-01) | Flaky: aset CDN kalender lambat | `BasePage.settle()` dengan batas 10 detik |
| Beberapa butir *timeout* bersamaan | Lingkungan: E2E berjalan paralel dengan uji beban di server single-process | Eksekusi ulang; E2E tidak dijalankan bersamaan dengan uji beban |
| Dua tiket bentrok sama-sama approved di SQLite | **Bug aplikasi** (D-03) | Diperbaiki (`whereDate`) + test regresi |

## 9. Etika Pengujian

- Hanya memakai akun demo hasil seeder dan data fiktif; tidak ada data pribadi nyata di skrip, laporan, atau tangkapan layar.
- Password akun demo hanya untuk lingkungan uji; seeder menolak password default di production.
- Pemindaian keamanan dan uji beban hanya terhadap instance lokal milik sendiri.
- Hasil gagal dilaporkan apa adanya, termasuk kegagalan akibat kesalahan skrip, beserta diagnosisnya.

## 10. Menjalankan Pengujian

| Lapis | Perintah | Dokumentasi |
|---|---|---|
| Analisis statis | `vendor/bin/phpstan analyse` | `phpstan.neon` |
| Unit + feature | `php -d extension=pdo_sqlite vendor/bin/phpunit` | — |
| HTTP | `npx newman run tests/postman/MBS_Booking.postman_collection.json -e tests/postman/Lokal-Dev.postman_environment.json` | [tests/postman/README.md](../tests/postman/README.md) |
| E2E | `BROWSER=firefox python tests/e2e/blackbox.py` | [tests/e2e/README.md](../tests/e2e/README.md) |
| Kinerja | `jmeter -n -t tests/performance/...jmx` | [tests/performance/README.md](../tests/performance/README.md) |
