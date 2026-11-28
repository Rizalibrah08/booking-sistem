# Kerangka Artikel Ilmiah (AIMRaD) — MBS Booking

> Bahan bimbingan untuk menulis artikel sendiri, bukan naskah jadi. Struktur mengikuti materi "Struktur Artikel Ilmiah" (Pertemuan 9): **A**bstract, **I**ntroduction, **M**aterials & Methods, **R**esults **a**nd **D**iscussion, ditambah Daftar Pustaka. Untuk artikel pendek boleh AIM(RaD)C.
>
> Sebelum menulis: pastikan jurnal/kampus sasaran, gaya sitasi, batas kata, dan kebijakan penggunaan AI ke dosen atau panduan penulis — bahan ajar tidak mengaturnya. Semua angka di bawah berasal dari pengujian proyek ini (28 November 2026) dan dapat dicek di `docs/hasil-uji/` serta laporan pengujian.

## Pilihan fokus dan judul

Pilih satu fokus agar artikel tidak melebar. Judul ideal < 15 kata, memuat fokus, objek, dan konteks.

| Fokus | Contoh arah judul (silakan rumuskan sendiri) | Data utama yang dipakai |
|---|---|---|
| A. Pengujian | Pengujian berlapis (unit, HTTP, E2E, non-fungsional) pada sistem pendukung keputusan peminjaman fasilitas sekolah | 108 test PHPUnit, 45 butir E2E × 3 browser, 188 assertion Newman, JMeter, ZAP, 14 defect |
| B. Algoritma | Koreksi kriteria biaya/manfaat pada SAW untuk penjadwalan fasilitas: analisis defect dan verifikasi | D-01, D-02, contoh perhitungan sebelum/sesudah, test pairwise & data-driven |
| C. Pemeliharaan | Pemeliharaan korektif, adaptif, perfektif, dan preventif pada aplikasi Laravel: studi kasus | Klasifikasi M-01 s.d. M-21, metrik V(G), PHPStan, coverage, UU PDP |

## A — Abstrak (150–250 kata; tanpa sitasi)

Urutan isi:
1. Masalah konkret (1 kalimat): bentrok jadwal fasilitas sekolah diputuskan subjektif / aplikasi SPK berisiko memberi keputusan yang tidak adil bila logikanya salah.
2. Tujuan: kata kerja yang bisa diperiksa (menguji, mengukur, memperbaiki, membandingkan).
3. Metode: aplikasi Laravel 12 dengan SAW tiga kriteria + Hak Veto; teknik uji (EP, BVA, decision table, state transition, pairwise); alat (PHPUnit, Playwright, Newman, JMeter, OWASP ZAP).
4. Hasil dengan angka (pilih yang sesuai fokus), misalnya: 14 defect tercatat, 13 diperbaiki; 45/45 butir E2E lulus di Chromium, Firefox, WebKit; coverage baris 95,70% dan branch 88,71%; p95 1,73 detik pada 25 pengguna serentak; 0 temuan High yang valid pada ZAP.
5. Implikasi (1 kalimat).

Kata kunci (3–5), misalnya: sistem pendukung keputusan, simple additive weighting, pengujian perangkat lunak, pemeliharaan perangkat lunak, Laravel.

## I — Pendahuluan (umum → karya sebelumnya → celah → tujuan)

- **Masalah**: peminjaman fasilitas MBS A.R. Fachruddin dicatat manual; jadwal bertumpuk; prioritas subjektif (PRD bagian 1.1). `[PERLU DATA: angka/kejadian bentrok nyata di sekolah bila ada]`
- **Pendekatan yang sudah ada**: SAW sebagai metode MADM yang umum dipakai untuk SPK. `[PERLU RUJUKAN: sumber primer SAW — kandidat Hwang & Yoon (1981) Multiple Attribute Decision Making, metadata perlu dicek manual]`; `[PERLU RUJUKAN: 2–3 artikel penerapan SAW untuk penjadwalan/peminjaman ruang, dari jurnal SINTA]`
- **Celah**: penerapan SAW pada aplikasi sering tidak diuji secara sistematis; kesalahan jenis kriteria (cost/benefit) atau cakupan alternatif bisa lolos tanpa terdeteksi. Tulis celah secara spesifik dan hanya setelah membaca literaturnya.
- **Tujuan** (kalimat terakhir pendahuluan): misalnya "Penelitian ini menguji dan memperbaiki …".

## M — Metode (cukup rinci agar dapat diulang)

1. **Objek**: MBS Booking — Laravel 12, PHP 8.2+, MySQL/MariaDB; peran Admin, Kepsek, Guru, Staf (SRS bagian 5).
2. **Model keputusan**: C1 jabatan (bobot 0,40), C2 urgensi (0,35), C3 lead time (0,25); semua benefit; normalisasi r = x/max; V = Σ w·r; skor seri → pengaju pertama; Hak Veto untuk Kepsek/Admin non-siswa (SRS FR-40 s.d. FR-51). Sertakan rumus.
3. **Desain pengujian**: kebutuhan FR/NFR → kelas uji (matriks ketertelusuran di laporan pengujian); teknik EP, BVA, decision table, state transition, pairwise (12 kombinasi all-pairs dari 36).
4. **Lingkungan & alat**: Windows 11, AMD Ryzen 3 3250U, RAM 14 GB; PHPUnit 11.5 + Xdebug (coverage baris/branch/path); Playwright (POM, Chromium/Firefox/WebKit); Postman + Newman; JMeter 5.6.3 pada Apache 2.4.58 + MariaDB 10.4.32; OWASP ZAP 2.17.0; PHPStan/Larastan level 6.
5. **Metrik**: pass rate, defect density per KLOC, V(G) McCabe, coverage, p95 waktu respons, error rate. Rujukan V(G): McCabe (1976).
6. **Klasifikasi pemeliharaan**: ISO/IEC 14764 (korektif, adaptif, perfektif, preventif). `[PERLU RUJUKAN: ISO/IEC/IEEE 14764 — cantumkan edisi yang benar-benar dibaca]`; hukum evolusi perangkat lunak: Lehman (1980).

## R — Hasil (sajikan; tafsiran di Pembahasan)

Tabel/gambar yang disarankan (datanya sudah tersedia):

| No | Isi | Sumber data |
|---|---|---|
| Tabel 1 | Contoh perhitungan SAW sebelum vs sesudah koreksi C3 (Budi vs Dewi: 0,8325 vs 0,6930 → 1,0000 vs 0,5250) | README, `tests/Unit/data/saw_cases.csv` |
| Tabel 2 | Daftar defect (14), severity, cara ditemukan (analisis kode, eksplorasi, ZAP), status | Laporan pengujian |
| Tabel 3 | Rekap pengujian per lapis: unit 61, feature 47, HTTP 43 request/188 assertion, E2E 45 butir × 3 browser | `docs/hasil-uji/` |
| Tabel 4 | Coverage: baris 95,70%, branch 88,71%, path 48,71%; V(G) maksimum 11 → 8 setelah refactor | `docs/hasil-uji/coverage/` |
| Tabel 5 | Kinerja: 25 VU p95 1.729 ms error 0%; 50 VU p95 5.357 ms; 100 VU p95 23.792 ms error 3,41%; pulih pada 10 VU | `docs/hasil-uji/nonfungsional/` |
| Tabel 6 | Temuan ZAP per risiko dan tindak lanjut | `docs/KEAMANAN.md` |

## D — Pembahasan (mulai dari hasil, tutup dengan kembali ke pendahuluan)

Pertanyaan pemandu:
- Mengapa D-01 (C3 bertipe cost padahal skor sudah "makin awal makin besar") tidak terdeteksi oleh 4 test awal? Apa peran BVA dan test berbasis sifat (dominasi, monotonisitas)?
- Mengapa D-02 dan D-03 hanya muncul pada skenario tertentu (tiga tiket bertumpuk sebagian; basis data SQLite)? Kaitkan dengan decision table dan lingkungan uji.
- Apa arti coverage path 49% walau baris 96%? (jalur kombinasi kondisi belum semua diuji).
- Batas kapasitas: titik patah 25–50 VU, bottleneck pada PHP/bcrypt dan antrean koneksi, bukan basis data.
- Keterbatasan: satu mesin uji yang sibuk, SQLite untuk test, area admin tidak dipindai aktif, durasi soak dipersingkat.
- Kembali ke tujuan di pendahuluan: apakah pengujian berlapis berhasil menemukan dan mencegah defect yang mengubah keputusan prioritas?

## Simpulan (bila memakai AIM(RaD)C)

Jawab tujuan dengan angka utama; saran yang bisa dikerjakan dan berasal dari temuan (misalnya TD-01 kalender, TD-09 CSP, TD-10 kapasitas login).

## Daftar Pustaka

Rujukan yang sudah diverifikasi lewat Crossref/OpenAlex (format APA, silakan sesuaikan gaya jurnal):

- Lehman, M. M. (1980). Programs, life cycles, and laws of software evolution. *Proceedings of the IEEE*, *68*(9), 1060–1076. https://doi.org/10.1109/proc.1980.11805
- McCabe, T. J. (1976). A complexity measure. *IEEE Transactions on Software Engineering*, *SE-2*(4), 308–320. https://doi.org/10.1109/tse.1976.233837

Rujukan dari bahan ajar (buku; cek edisi yang dibaca):
- Graham, D., Black, R., & Van Veenendaal, E. (2020). *Foundations of Software Testing: ISTQB Certification* (4th ed.). Cengage Learning.
- Jorgensen, P. C. (2017). *Software Testing: A Craftsman's Approach* (4th ed.). CRC Press.

Masih perlu dicari dan dibaca sendiri:
- `[PERLU RUJUKAN: sumber primer SAW]`
- `[PERLU RUJUKAN: penerapan SAW pada sistem peminjaman/penjadwalan di jurnal nasional]`
- `[PERLU RUJUKAN: ISO/IEC/IEEE 14764]`
- `[PERLU RUJUKAN: UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi — sumber resmi JDIH]`

## Daftar periksa sebelum mengirim

- [ ] Struktur AIMRaD lengkap; pendahuluan diakhiri tujuan; pembahasan kembali ke pendahuluan.
- [ ] Setiap angka sama dengan laporan pengujian dan `docs/hasil-uji/`.
- [ ] Setiap rujukan sudah dibaca dan benar-benar mendukung kalimat yang mengutipnya.
- [ ] Uji kemiripan (plagiarisme) dijalankan.
- [ ] Pernyataan penggunaan AI dicantumkan sesuai kebijakan jurnal/kampus.
