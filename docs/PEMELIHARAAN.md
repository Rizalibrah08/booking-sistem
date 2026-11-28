# Dokumen Pemeliharaan Perangkat Lunak — MBS Booking

> Siklus pemeliharaan 28 November 2026 · basis: commit `aec3c35` (v2.2.0) · target rilis 3.0.0 · pasangan: [CHANGELOG.md](../CHANGELOG.md), [KEAMANAN.md](KEAMANAN.md), [STRATEGI_PENGUJIAN.md](STRATEGI_PENGUJIAN.md)

Siklus ini didominasi pemeliharaan **korektif** (8 defect) dan **preventif** (pengujian otomatis, refactor, analisis statis), ditambah fitur **perfektif** yang menutup kebutuhan pengguna dan satu perubahan **adaptif** karena regulasi (UU PDP). Klasifikasi mengikuti ISO/IEC 14764 sebagaimana dibahas pada materi Pertemuan 9.

## 1. Klasifikasi Pemeliharaan (ISO/IEC 14764)

Atribut setiap jenis mengikuti materi P9: korektif bersifat reaktif dengan urgensi sedang–sangat tinggi; adaptif reaktif/proaktif dengan urgensi mengikuti tenggat; perfektif proaktif dengan urgensi rendah–sedang; preventif proaktif untuk menekan technical debt.

| ID | Perubahan | Jenis | Sifat | Pemicu | Urgensi | Titik fokus | Rujukan |
|---|---|---|---|---|---|---|---|
| M-01 | Kriteria C3 (Lead Time) menjadi benefit | Korektif | Reaktif | Analisis kode: pengaju awal justru kalah | Tinggi | Logika SAW | D-01 |
| M-02 | Keputusan konflik hanya untuk tiket baru | Korektif | Reaktif | Tiket yang tidak saling bentrok ikut ditolak | Tinggi | Logika konflik | D-02 |
| M-03 | `whereDate` pada query tanggal | Korektif | Reaktif | Deteksi konflik tidak berjalan di SQLite | Sangat tinggi | Query konflik & dashboard | D-03 |
| M-04 | Notifikasi tiket tergeser/dibatalkan | Perfektif | Proaktif | Kebutuhan pengguna (transparansi) | Sedang | Notifikasi | D-04, FR-71 |
| M-05 | Pembatalan hanya untuk pending/approved | Korektif | Reaktif | Alasan penolakan bisa tertimpa | Sedang | Pembatalan | D-05 |
| M-06 | Soft delete aset & pengguna | Preventif | Proaktif | Risiko kehilangan riwayat (cascade) | Sedang | Integritas data | D-06 |
| M-07 | Validasi penanggung jawab = Guru | Korektif | Reaktif | Celah request manual | Sedang | Validasi | D-07 |
| M-08 | Tolak jam mulai yang sudah lewat | Korektif | Reaktif | Data tidak valid | Rendah | Validasi | D-08 |
| M-09 | Zona waktu Asia/Jakarta | Korektif | Reaktif | Data "hari ini" salah pukul 00.00–07.00 | Sedang | Konfigurasi | D-09 |
| M-10 | `min-w-0` pada layout | Korektif | Reaktif | Tampilan HP melebar | Rendah | Antarmuka | D-10 |
| M-11 | Manajemen pengguna, ganti password, bobot SAW, ekspor CSV | Perfektif | Proaktif | Kebutuhan PRD (US-16 s.d. US-19) | Sedang | Fitur baru | FR-70 s.d. FR-73 |
| M-12 | Jejak audit (activity log) | Perfektif / Preventif | Proaktif | Kontrol internal & audit (P1) | Sedang | Keamanan, akuntabilitas | FR-74 |
| M-13 | Hapus data pribadi (anonimisasi) | Adaptif | Proaktif | Regulasi UU No. 27/2022 (PDP) | Sedang–tinggi | Data pribadi | FR-76 |
| M-14 | `BookingService` + transaksi + row lock | Preventif | Proaktif | Duplikasi kode & risiko race condition | Sedang | Arsitektur | T-04, T-14 |
| M-15 | Refactor `withValidator` (V(G) 11 → ≤ 5) | Preventif | Proaktif | Metrik kompleksitas > 10 | Rendah | Maintainability | Bagian 6 |
| M-16 | PHPStan level 6, CI, test berlapis | Preventif | Proaktif | Mencegah regresi | Sedang | Proses QA | — |
| M-17 | Pembaruan dependensi (advisory keamanan) | Korektif / Preventif | Reaktif | `composer audit`: 59 advisory | Tinggi | Keamanan | Bagian 5 |
| M-18 | `.env.example`, seeder password dari env | Adaptif | Proaktif | Lingkungan MySQL & keamanan akun demo | Sedang | Konfigurasi | NFR-09 |
| M-19 | Tolak input null byte (HTTP 400) | Korektif | Reaktif | Pemindaian OWASP ZAP: HTTP 500 | Sedang | Validasi input | D-12 |
| M-20 | URL locale kalender + Subresource Integrity | Korektif / Preventif | Reaktif | Locale 404; temuan ZAP (SRI) | Rendah | Antarmuka, rantai pasok | D-13 |
| M-21 | Header keamanan HTTP (CSP, anti-clickjacking, nosniff; global termasuk 404/419; `.htaccess` untuk berkas statis; tanpa `X-Powered-By`) | Korektif / Preventif | Reaktif | Temuan ZAP Medium | Sedang | Keamanan | D-14 |

## 2. Matriks Konteks Sistem

Format mengikuti matriks Dimensi | Perubahan (Sebab) | Strategi | Hasil (Akibat) pada materi P9.

| Dimensi | Perubahan (Sebab) | Strategi | Hasil (Akibat) |
|---|---|---|---|
| Teknis | Basis data lokal SQLite berbeda perilaku dari MySQL (tipe tanggal); dependensi memiliki advisory keamanan; PHP 8.5 di lingkungan pengembang | Adaptif + korektif: query portabel (`whereDate`), pembaruan dependensi dalam rentang versi, CI menjalankan audit & test | Konflik terdeteksi di kedua basis data; advisory ditutup; regresi terdeteksi otomatis |
| Bisnis | Sekolah butuh keputusan prioritas yang adil dan transparan, laporan pemakaian, pengelolaan akun tanpa programmer | Perfektif: koreksi SAW, notifikasi, menu Pengguna, bobot SAW, ekspor CSV | Keputusan bisa dijelaskan (skor + alasan), admin mandiri |
| Legal | UU No. 27/2022 (PDP): hak subjek data menghapus data pribadinya; soft delete saja tidak cukup | Adaptif: fitur anonimisasi + kebijakan retensi (Bagian 3) | Permintaan penghapusan bisa dipenuhi tanpa merusak arsip tiket |
| Operasional | Pengajuan bersamaan, kebutuhan menelusuri siapa mengubah apa, beban saat jam sibuk | Preventif: transaksi + row lock, jejak audit, uji beban JMeter | Tidak ada double booking, kejadian bisa diaudit, kapasitas diketahui |

## 3. Analisis UU PDP terhadap Soft Delete

Materi P9 mencontohkan arsitektur yang hanya mendukung soft delete harus diubah ketika *right to be forgotten* berlaku. MBS Booking memakai soft delete agar riwayat peminjaman tetap utuh (D-06), sehingga perlu penyesuaian:

| Aspek | Keputusan |
|---|---|
| Penonaktifan biasa (pegawai pindah) | Soft delete: akun tidak bisa login, nama tetap tampil di riwayat tiket. |
| Permintaan penghapusan data pribadi | Menu **Hapus Data Pribadi**: nama → "Pengguna Terhapus #id", email → alamat anonim, password diacak, notifikasi dihapus, akun dinonaktifkan. Tiket tetap ada sebagai arsip anonim. Tercatat di jejak audit tanpa data pribadi. |
| Data yang belum tercakup | `nama_siswa` pada tiket peminjaman siswa dan alamat IP di jejak audit — masuk register technical debt (TD-03, TD-04). |
| Kebijakan retensi (usulan) | Tiket dan jejak audit disimpan 2 tahun ajaran, lalu dianonimkan/dihapus terjadwal. Perlu persetujuan pihak sekolah. |

## 4. Analisis Dampak dan Rencana Regresi

| Perubahan | Modul terdampak | Risiko regresi | Test regresi wajib |
|---|---|---|---|
| M-01, M-02, M-14 (logika SAW & konflik) | `SawCalculatorService`, `BookingService`, kedua `PeminjamanController` | Tinggi: keputusan prioritas berubah | `SawScoringTest`, `SawDataDrivenTest`, `ConflictResolutionTest`, `BookingFlowTest`, E2E TC-04, TC-05, Newman folder 03 |
| M-03, M-09 (tanggal & zona waktu) | Query konflik, dashboard, validasi | Sedang | `BookingFlowTest::test_dashboards_count_todays_bookings`, `LeadTimeBoundaryTest`, E2E TC-03-04 |
| M-06, M-13 (soft delete & anonimisasi) | Model User/Asset, relasi Peminjaman | Sedang: data lama hilang dari tampilan | `AdminToolsTest`, `AuditAndPrivacyTest`, `CrudPagesTest`, E2E TC-08, TC-09 |
| M-12 (jejak audit) | Semua aksi tulis | Rendah: kegagalan pencatatan tidak menggagalkan aksi | `AuditAndPrivacyTest` |
| M-15 (refactor validasi) | `StorePeminjamanRequest` | Rendah | `BookingFlowTest` (validasi), E2E TC-03 |
| M-17 (dependensi) | Seluruh aplikasi | Sedang | Seluruh suite: PHPUnit, PHPStan, Newman, E2E 3 browser |

Aturan regresi: setiap push menjalankan pipeline CI (`.github/workflows/tests.yml`). Perubahan pada logika SAW/konflik wajib menambah baris di `tests/Unit/data/saw_cases.csv` untuk kasus yang memicunya.

## 5. Keamanan Dependensi

`composer audit` sebelum siklus ini melaporkan 59 advisory pada 12 paket, termasuk 1 critical pada `laravel/framework` 12.58. `npm audit` melaporkan 0 kerentanan pada dependensi produksi dan 10 pada perangkat pengembangan.

Tindakan (M-17): `composer update --with-all-dependencies` dalam rentang versi `composer.json` (Laravel tetap 12.x, kini 12.74.0) dengan `config.platform.php = 8.2.0` agar lock file tetap bisa dipasang di PHP 8.2–8.5; `npm audit fix` tanpa `--force`. Hasil: `composer audit` dan `npm audit` 0 temuan. Regresi penuh (PHPUnit, PHPStan, Newman, E2E 3 browser) dijalankan ulang setelah pembaruan; hasil di `docs/hasil-uji/`.

## 6. Metrik Maintainability

| Metrik | Sebelum siklus (v2.2.0) | Sesudah | Cara ukur |
|---|---|---|---|
| Method dengan V(G) > 10 | — (belum diukur) | 0 (sebelum refactor M-15: 1, `withValidator` = 11) | Skrip tokenizer PHP, V(G) = titik keputusan + 1 |
| V(G) maksimum / rata-rata | — | 8 / 1,95 (118 method) | idem |
| LOC efektif `app/` | ± 1.000 | 1.156 | Baris kode tanpa komentar/baris kosong |
| Temuan PHPStan level 6 | 67 (saat pertama dijalankan) | 0, tanpa baseline | `vendor/bin/phpstan analyse` |
| Test PHPUnit | 6 (4 lead time/bobot + 2 contoh bawaan) | 108 (326 assertion) | `vendor/bin/phpunit` |
| Code coverage baris / branch / path | — | 95,70% / 88,71% / 48,71% | Xdebug `--path-coverage` (`docs/hasil-uji/coverage/`) |
| Defect density | — | 12,1 defect/KLOC (14 defect / 1,156 KLOC) | Jumlah defect ÷ LOC efektif × 1.000 |

## 7. Register Technical Debt

| ID | Utang teknis | Dampak | Rencana | Jenis |
|---|---|---|---|---|
| TD-01 | Kalender memuat seluruh tiket dan menampilkan nama peminjam lain (D-11) | Lambat seiring data tumbuh; privasi | Endpoint JSON per rentang tanggal, label "Terpakai" | Perfektif |
| TD-02 | FullCalendar dimuat dari CDN (kini dengan SRI) | Bergantung internet di sisi klien | Bundel lewat npm/Vite | Preventif |
| TD-09 | CSP masih mengizinkan `'unsafe-inline'` karena script dan handler inline di view | Perlindungan XSS belum maksimal | Pindahkan script inline ke berkas JS, pakai nonce | Preventif |
| TD-10 | Login berat di beban tinggi (bcrypt cost 12 ≈ 540 ms CPU; p95 login 2,66 dtk pada 25 VU) | Antrean saat jam sibuk login | PHP-FPM + Nginx, KeepAlive pendek, `config/route/view:cache`; cost bcrypt dipertahankan | Perfektif |
| TD-03 | `nama_siswa` pada tiket belum ikut proses anonimisasi | Kepatuhan PDP belum lengkap | Tambah anonimisasi per tiket siswa | Adaptif |
| TD-04 | Alamat IP di jejak audit tanpa masa retensi | Data pribadi tersimpan lama | Penghapusan terjadwal sesuai kebijakan retensi | Adaptif |
| TD-05 | Otorisasi via middleware + cek manual, belum Policy | Aturan tersebar | Pindah ke Laravel Policy | Preventif |
| TD-06 | Foreign key `ON DELETE CASCADE` masih terdefinisi | Hard delete manual bisa menghapus riwayat | Ubah ke `restrictOnDelete` lewat migrasi | Preventif |
| TD-07 | Evaluasi ulang tiket yang kalah saat pemenang dibatalkan (FR-66) | Slot kosong tidak otomatis jatuh ke peminjam berikutnya | Antrian/penilaian ulang saat pembatalan | Perfektif |
| TD-08 | Email notifikasi masih driver `log` | Pengguna hanya melihat notifikasi in-app | Konfigurasi SMTP sekolah | Adaptif |

## 8. Prosedur Troubleshooting (6 Tahap)

Mengikuti alur materi P1: identifikasi → kumpulkan informasi → isolasi → hipotesis → uji hipotesis → solusi permanen & uji ulang.

| Tahap | Yang dilakukan di MBS Booking | Contoh nyata (D-03) |
|---|---|---|
| 1. Identifikasi masalah | Catat gejala dari laporan pengguna, test yang gagal, atau Jejak Audit | Dua tiket di slot sama sama-sama approved |
| 2. Kumpulkan informasi | `storage/logs/laravel.log`, menu Jejak Audit, versi & konfigurasi (`.env`), data tiket terkait | Konfigurasi memakai SQLite |
| 3. Isolasi penyebab | Ulangi pada basis data uji; tulis test yang gagal (PHPUnit/E2E) | Feature test konflik gagal hanya di SQLite |
| 4. Susun hipotesis | Rumuskan penyebab yang bisa diuji | Kolom `tgl_pakai` tersimpan beserta jam sehingga `where('tgl_pakai', 'Y-m-d')` tidak cocok |
| 5. Uji hipotesis | Ubah satu hal, jalankan test | Ganti ke `whereDate` → test lulus |
| 6. Solusi permanen & uji ulang | Commit perbaikan + test, jalankan seluruh suite (regresi), catat di CHANGELOG | Entri D-03; 78 test + E2E 3 browser lulus |

Pemantauan proaktif (pendekatan CAATT): Admin meninjau menu **Jejak Audit** setiap minggu dengan filter "Login gagal" dan "Data pribadi pengguna dihapus", serta setiap ada keluhan keputusan prioritas.

## 9. Template Change Request

| Kolom | Isi |
|---|---|
| ID CR | CR-YYYY-NNN |
| Tanggal & pengaju | |
| Deskripsi perubahan | |
| Jenis pemeliharaan | Korektif / Adaptif / Perfektif / Preventif |
| Pemicu & dimensi konteks | Teknis / Bisnis / Legal / Operasional |
| Urgensi | Rendah / Sedang / Tinggi / Sangat tinggi |
| Modul terdampak & analisis dampak | |
| Test regresi yang wajib | |
| Keputusan (disetujui/ditolak) & oleh | |
| Status | Diajukan → Disetujui → Dikerjakan → Diuji → Dirilis |
| Rilis / entri CHANGELOG | |
