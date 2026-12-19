# Naskah Presentasi Singkat (10 Menit): Skenario Pengujian MBS Booking

Durasi target: sekitar 10 menit (±40 detik per slide), ditambah sesi tanya jawab. Slide yang dipakai sama dengan versi lengkap.
Teks di dalam *[kurung miring]* adalah petunjuk gerak/aksi, tidak dibacakan.

## Pembagian slide

| Presenter | NIM | Slide | Bagian | Durasi |
|---|---|---|---|---|
| Muhamad Aditya Saputra | 411231139 | 1–5 | Pembukaan, konteks, strategi, kebutuhan ke skenario, teknik desain uji | ±3 menit |
| Muhammad Rizal Ibrahim | 411231196 | 6–10 | Peta kelas uji, decision table, BVA, state transition, anatomi butir uji | ±3,5 menit |
| Dimas Bakti Pratama | 411231134 | 11–15 | API Postman/Newman, kinerja dan keamanan, hasil, bug, kesimpulan | ±3,5 menit |

Serah terima terjadi di akhir slide 5 (Aditya ke Rizal) dan akhir slide 10 (Rizal ke Dimas).

Tips agar tetap 10 menit: jangan membaca isi slide kata per kata. Cukup tunjuk bagian yang disebut, lalu lanjut. Rincian yang dihilangkan dari versi ini ada di naskah lengkap dan bisa dipakai saat tanya jawab.

---

## Slide 1 — Pembukaan (±30 detik)

**Presenter: Muhamad Aditya Saputra**

Assalamualaikum warahmatullahi wabarakatuh. Kami dari kelompok pengembang MBS Booking: saya Muhamad Aditya Saputra, bersama Muhammad Rizal Ibrahim dan Dimas Bakti Pratama. Kami akan mempresentasikan skenario pengujian MBS Booking, sistem peminjaman fasilitas sekolah yang memakai SAW dan Hak Veto. Saya membawakan konteks dan strategi, Rizal skenario inti, dan Dimas hasil serta kesimpulannya.

---

## Slide 2 — Konteks: objek uji dan aturan keputusannya (±40 detik)

**Presenter: Muhamad Aditya Saputra**

*[Tunjuk kolom kiri]* Aplikasi ini punya empat peran: Admin, Kepala Sekolah, Guru, dan Staf. Admin dan Kepala Sekolah memegang Hak Veto.

*[Tunjuk kolom kanan]* Bagian paling berisiko adalah saat dua pengajuan meminta ruangan yang sama di jam yang sama. Aplikasi memutuskan dengan skor SAW dari tiga kriteria: Jabatan 0,40, Urgensi 0,35, dan Lead time 0,25. Karena itu sebagian besar skenario kami fokuskan di sini.

---

## Slide 3 — Strategi: piramida pengujian berlapis (±40 detik)

**Presenter: Muhamad Aditya Saputra**

*[Tunjuk piramida dari bawah]* Strateginya mengikuti piramida pengujian: 61 unit test, 47 feature test, 43 request API dengan Postman dan Newman, dan 45 butir uji end-to-end yang dijalankan di tiga browser. Makin ke bawah makin cepat dan banyak.

*[Tunjuk kuadran]* Keempat kuadran pengujian agile juga terisi, termasuk exploratory testing, uji kinerja dengan JMeter, dan uji keamanan dengan OWASP ZAP.

---

## Slide 4 — Dari kebutuhan ke skenario (±40 detik)

**Presenter: Muhamad Aditya Saputra**

*[Tunjuk langkah 1–5]* Setiap skenario bisa ditelusuri ke kebutuhan. Kebutuhan di SRS diberi ID, dipilihkan teknik desain uji, lalu menjadi 14 kelas uji dan 45 butir uji, dan dieksekusi dengan bukti.

*[Tunjuk contoh jejak]* Contohnya, FR-43 tentang Hak Veto diuji dengan decision table di TC-05, dan butir TC-05-01 hasilnya Pass.

---

## Slide 5 — Enam teknik desain uji (±40 detik)

**Presenter: Muhamad Aditya Saputra**

Kami memakai enam teknik: equivalence partitioning, boundary value analysis, decision table, state transition, pairwise, serta data-driven dan BDD. Contohnya, pairwise memangkas 36 kombinasi kriteria SAW menjadi 12 tanpa kehilangan pasangan nilai yang diuji.

*[Serah terima]* Hasilnya berupa peta skenario, yang akan dijelaskan oleh Rizal.

---

## Slide 6 — Peta 14 kelas uji, 45 butir (±30 detik)

**Presenter: Muhammad Rizal Ibrahim**

Terima kasih, Aditya. Ke-45 butir uji terbagi ke 14 kelas. *[Tunjuk TC-03 sampai TC-07]* Kelompok terbesar adalah peminjaman dan keputusan, 19 butir, karena kesalahan di sini langsung mengganggu jadwal sekolah.

---

## Slide 7 — Decision table: keputusan konflik jadwal (±50 detik)

**Presenter: Muhammad Rizal Ibrahim**

Ini inti skenario kami. Tiga kondisi, yaitu bentrok atau tidak, siapa pemegang Hak Veto, dan perbandingan skor SAW, menghasilkan enam aturan. *[Tunjuk tabel]* Singkatnya: tidak bentrok langsung disetujui, Hak Veto selalu menang, lalu skor SAW yang lebih tinggi menang, dan kalau seri pengaju pertama menang. Setiap aturan punya minimal satu butir uji.

*[Tunjuk catatan]* Aturan R4 menangkap defect D-02: tiket yang menang sempat ikut menolak tiket lain yang tidak bentrok.

---

## Slide 8 — Boundary value analysis (±40 detik)

**Presenter: Muhammad Rizal Ibrahim**

Untuk setiap batas kami menguji tepat di bawah, di, dan di atas batas. Login diblokir di percobaan ke-6, password minimal 8 karakter, dan skor lead time berubah di H-3 dan H-7. Pengujian lead time inilah yang menemukan defect D-01.

---

## Slide 9 — State transition: siklus status tiket (±40 detik)

**Presenter: Muhammad Rizal Ibrahim**

*[Ikuti panah]* Tiket bisa approved, rejected, atau canceled. Tiket approved bisa dibatalkan, atau tergeser tiket lain dengan notifikasi ke pemiliknya.

*[Tunjuk transisi terlarang]* Kami juga menguji transisi yang tidak boleh terjadi: tiket rejected atau canceled tidak boleh dibatalkan lagi. Pelanggaran ini adalah defect D-05.

---

## Slide 10 — Anatomi satu butir uji: TC-04-03 (±40 detik)

**Presenter: Muhammad Rizal Ibrahim**

Ini contoh satu butir lengkap, TC-04-03. Tiket A dan C sudah approved dan tidak saling bentrok. Lalu tiket B diajukan dan bentrok dengan keduanya. Hasil yang diharapkan: hanya B yang ditolak, A dan C tetap approved. Hasilnya Pass di tiga browser, dengan tangkapan layar otomatis dari Playwright.

*[Serah terima]* Skenario yang sama juga kami uji di level API, yang akan dibawakan oleh Dimas.

---

## Slide 11 — Postman/Newman: alur berantai di level API (±40 detik)

**Presenter: Dimas Bakti Pratama**

Terima kasih, Rizal. *[Ikuti alur request]* Di Postman, alurnya berantai: login, kirim pengajuan, simpan id tiket, baca statusnya, batalkan, lalu cek lagi. Setiap POST mengambil token CSRF terbaru, jadi perlindungan CSRF tidak perlu dimatikan. Totalnya 43 request dan 188 assertion, semuanya lulus.

---

## Slide 12 — Skenario kinerja dan keamanan (±40 detik)

**Presenter: Dimas Bakti Pratama**

Kebutuhan non-fungsional kami tulis terukur, misalnya p95 di bawah 2 detik saat 25 pengguna. *[Tunjuk grafik]* Kinerja diuji dengan JMeter: load test sampai 25 pengguna, stress test sampai 100, dan soak test 10 menit. *[Tunjuk kolom kanan]* Keamanan diuji dengan OWASP ZAP sebagai tamu, sebagai pengguna login, lalu retest setelah perbaikan.

---

## Slide 13 — Hasil eksekusi skenario (±50 detik)

**Presenter: Dimas Bakti Pratama**

*[Tunjuk angka]* Semua skenario fungsional lulus: 108 test PHPUnit, 45 butir E2E di setiap browser, dan 188 assertion API, dengan coverage 95,70 persen. Kinerja lulus bersyarat: p95 keseluruhan 1,73 detik dengan error 0 persen, tetapi di fase puncak sempat 2,02 detik.

*[Tunjuk bagian defect]* Kami menemukan 14 defect. Tiga belas sudah Closed dan diverifikasi ulang dengan test otomatis. Satu masih Open, D-11 berprioritas Low.

---

## Slide 14 — Bug yang ditangkap oleh skenario (±40 detik)

**Presenter: Dimas Bakti Pratama**

Tiga defect terberat semuanya di area keputusan konflik. *[Tunjuk kartu]* D-03, Critical: deteksi konflik tidak jalan sehingga dua tiket bisa sama-sama disetujui. D-01, High: lead time salah diset sebagai cost. D-02, High: tiket yang tidak bentrok ikut ditolak. Ketiga skenario ini sekarang menjadi test regresi.

---

## Slide 15 — Kesimpulan: keputusan Go/No-Go (±50 detik)

**Presenter: Dimas Bakti Pratama**

*[Tunjuk tiga kolom]* Keputusan kami: GO untuk pemakaian lokal di sekolah. GO bersyarat untuk jaringan sekolah, setelah D-11 diperbaiki, aplikasi dipindah ke server sendiri, dan SMTP dikonfigurasi. NO-GO untuk server publik.

*[Tunjuk pelajaran]* Pelajarannya: skenario yang diturunkan dari kebutuhan ber-ID bisa ditelusuri, teknik desain uji menemukan bug yang lolos uji biasa, dan otomatisasi membuat regresi penuh selesai sekitar 16 menit.

Demikian presentasi dari kami. Terima kasih, dan kami persilakan jika ada pertanyaan.

---

## Cadangan: antisipasi pertanyaan

Bank pertanyaan yang lebih rinci untuk setiap slide, beserta jawabannya, ada di berkas terpisah `Bank_Pertanyaan_Per_Slide.md` (dan versi PDF-nya).

Pertanyaan dijawab oleh presenter yang membawakan bagian terkait. Nama penjawab yang disarankan tertulis di dalam kurung.

**Kenapa bobot C1 paling besar?** (Aditya)
Bobot ditetapkan bersama pihak sekolah. Bobotnya hanya 0,40 sehingga urgensi dan lead time tetap bisa membalik hasil, dan Admin bisa mengubahnya lewat menu Bobot SAW.

**Kenapa pairwise cukup 12 dari 36 kombinasi?** (Aditya)
Sebagian besar bug dipicu interaksi dua faktor. Pairwise menjamin setiap pasangan nilai muncul minimal sekali.

**Kenapa D-11 dibiarkan Open?** (Dimas)
Prioritasnya Low dan hanya relevan bila aplikasi diakses di luar jaringan lokal, sehingga perbaikannya menjadi syarat GO bersyarat.

**Apa bedanya feature test dan E2E?** (Rizal)
Feature test menjalankan request langsung di PHPUnit tanpa browser, jadi cepat. E2E memakai browser sungguhan lewat Playwright, lebih lambat tetapi paling mirip pengguna asli.
