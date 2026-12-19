# Bank Pertanyaan per Slide: Skenario Pengujian MBS Booking

Pendamping untuk naskah lengkap dan naskah 10 menit. Setiap slide berisi pertanyaan yang mungkin diajukan dosen beserta jawaban singkatnya. Pertanyaan dijawab oleh presenter yang membawakan slide tersebut. Angka diambil dari Laporan Pengujian dan `docs/hasil-uji/` (data 28 November 2026).

| Presenter | Slide |
|---|---|
| Muhamad Aditya Saputra | 1–5 |
| Muhammad Rizal Ibrahim | 6–10 |
| Dimas Bakti Pratama | 11–15 |

Pertanyaan umum yang tidak terkait satu slide dijawab oleh Aditya sebagai pembuka, lalu bisa dilengkapi anggota lain.

---

## Slide 1 — Pembukaan (Aditya)

**Apa yang dimaksud skenario pengujian dalam presentasi ini?**  
Rangkaian kasus uji yang diturunkan dari kebutuhan di SRS. Setiap kasus berisi tujuan, prasyarat, langkah, data uji, hasil yang diharapkan, hasil aktual, dan bukti. Totalnya 14 kelas uji dengan 45 butir untuk black-box, ditambah test otomatis di lapis unit, feature, dan API.

**Kenapa data pengujian diambil pada satu tanggal saja, 28 November 2026?**  
Supaya semua angka berasal dari versi kode yang sama. Kalau angkanya diambil di hari berbeda, hasil satu lapis bisa tidak sebanding dengan lapis lain karena kodenya sudah berubah.

**Siapa yang menjadi penguji?**  
Penguji kami Bapak Giri Purnama, S.Pd., M.Kom., sesuai Lembar Persetujuan di laporan. Kami bertiga adalah pengembang sekaligus penyusun dan pelaksana skenario.

---

## Slide 2 — Konteks: objek uji dan aturan keputusannya (Aditya)

**Bagaimana cara menghitung skor SAW?**  
Ada empat langkah. Pertama, buat matriks dari tiket-tiket yang bentrok. Kedua, normalisasi setiap kriteria. Karena semuanya benefit, nilai dibagi nilai maksimum di kolomnya. Ketiga, kalikan dengan bobot lalu jumlahkan. Keempat, skor tertinggi menang, dan kalau seri, pengaju pertama yang menang.

**Berapa nilai mentah tiap kriteria?**  
C1 Jabatan: Kepala Sekolah 4 sampai Staf 2. C2 Urgensi: Ujian 4 sampai Ekskul 1. C3 Lead time: H-7 atau lebih bernilai 3, H-3 sampai H-6 bernilai 2, kurang dari H-3 bernilai 1.

**Kenapa lead time termasuk benefit, padahal biasanya waktu dianggap biaya?**  
Karena nilainya sudah dikodekan "makin awal makin besar". Kalau tetap diberi tipe cost, pengaju paling awal justru mendapat skor terendah. Kesalahan ini persis defect D-01 yang kami temukan.

**Apa itu Hak Veto dan siapa yang memilikinya?**  
Prioritas mutlak untuk tiket Kepala Sekolah dan Admin. Tiket dengan Hak Veto langsung menang tanpa perbandingan SAW. Hak ini tidak berlaku untuk peminjaman atas nama siswa.

**Kenapa fokus pengujian di konflik jadwal?**  
Karena di bagian itulah aplikasi mengambil keputusan otomatis yang berdampak langsung: ada tiket yang ditolak dan kegiatan yang batal. Bug di bagian lain biasanya hanya mengganggu tampilan, sedangkan bug di sini membuat orang kehilangan ruangan.

---

## Slide 3 — Strategi: piramida pengujian berlapis (Aditya)

**Kenapa memakai piramida, tidak langsung menguji di browser saja?**  
Test browser lambat dan mudah gagal karena hal di luar logika, misalnya jaringan atau animasi. Logika seperti skor SAW lebih cepat dan pasti diuji di unit test. Sebelum siklus ini kami hanya punya 6 test PHPUnit dan sisanya manual. Itu antipola *ice cream cone* yang ingin kami hindari.

**Apa beda unit test dan feature test di proyek ini?**  
Unit test menguji fungsi tanpa basis data, misalnya perhitungan SAW dan BVA lead time. Feature test menjalankan request HTTP ke aplikasi dengan basis data yang di-reset setiap test (`RefreshDatabase`), misalnya alur konflik, Hak Veto, dan notifikasi.

**Kenapa memilih Playwright, bukan Selenium atau Cypress?**  
Playwright punya satu API untuk Chromium, Firefox, dan WebKit, menunggu elemen secara otomatis, dan bisa menangani unduhan file untuk uji ekspor CSV. Cypress tidak mendukung WebKit secara penuh.

**Apa isi masing-masing kuadran?**  
Q1 adalah test teknis yang mendukung tim, yaitu unit test. Q2 adalah test bisnis yang mendukung tim, yaitu feature, API, dan E2E. Q3 adalah test bisnis yang mengkritik produk, yaitu dua sesi exploratory testing. Q4 adalah test teknis yang mengkritik produk, yaitu kinerja dengan JMeter dan keamanan dengan OWASP ZAP.

**Apakah test berjalan otomatis setiap ada perubahan kode?**  
Ya. Pipeline GitHub Actions berjalan setiap push dan pull request. Urutannya `composer audit`, PHPStan, PHPUnit dengan coverage, Newman, lalu Playwright di Chromium dan Firefox. Pengujian di WebKit dijalankan lokal.

---

## Slide 4 — Dari kebutuhan ke skenario (Aditya)

**Apa manfaat jejak dari kebutuhan ke bukti (traceability)?**  
Dua arah. Dari kebutuhan, kita bisa memastikan setiap kebutuhan punya test. Dari bukti, kita tahu test itu membuktikan kebutuhan yang mana. Kalau kebutuhan berubah, kita langsung tahu test mana yang harus diubah.

**Bagaimana memilih teknik desain uji untuk satu kebutuhan?**  
Dari bentuk kebutuhannya. Masukan yang punya kelompok valid dan tidak valid memakai equivalence partitioning. Masukan dengan batas angka memakai BVA. Aturan dengan beberapa kondisi memakai decision table. Perubahan status memakai state transition.

**Apakah semua kebutuhan diuji?**  
Hampir semua. Dua risiko belum diuji dan kami nyatakan terbuka di laporan. Pertama, pengiriman email lewat SMTP, karena driver mail masih "log" dan yang diverifikasi hanya notifikasi di dalam aplikasi. Kedua, dua pengajuan yang benar-benar bersamaan di slot yang sama, karena penguncian baris hanya efektif di MySQL dan belum ada skenario khususnya.

**Apa saja kolom di satu butir uji?**  
ID, tujuan, prasyarat, langkah, data uji, hasil yang diharapkan, hasil aktual, pasca-kondisi, status (Pass, Fail, atau Blocked), dan bukti tangkapan layar.

---

## Slide 5 — Enam teknik desain uji (Aditya)

**Apa beda equivalence partitioning dan BVA?**  
Equivalence partitioning membagi masukan ke kelompok yang perilakunya sama, lalu mengambil satu wakil per kelompok. BVA melengkapinya dengan menguji tepat di sekitar batas antarkelompok, karena kesalahan seperti salah tanda `<` dan `<=` muncul di sana.

**Bagaimana 12 kombinasi pairwise dipilih?**  
Dengan susunan all-pairs untuk tiga kriteria C1, C2, dan C3, sehingga setiap pasangan nilai dari dua kriteria mana pun muncul minimal sekali. Kombinasi lengkapnya 36. Test-nya ada di `SawPairwiseTest`.

**Apa itu data-driven testing di proyek ini?**  
Data uji dipisah dari kode test. Kasus SAW disimpan di `tests/Unit/data/saw_cases.csv` dan akun login di `tests/e2e/data/*.csv`. Menambah kasus cukup menambah satu baris CSV tanpa mengubah kode.

**Apakah skenario BDD dijalankan otomatis?**  
Berkas `.feature` dengan format Given-When-Then ada di `docs/pengujian/bdd/`. Setiap skenario dipetakan ke test otomatis yang sudah ada, jadi fungsinya sebagai spesifikasi yang bisa dibaca pihak sekolah, sedangkan eksekusinya lewat PHPUnit dan Playwright.

**Apakah ada teknik selain enam itu?**  
Ada use case atau transaction flow, misalnya alur Staf mengajukan, Guru menggeser, lalu Staf menerima notifikasi. Ada juga exploratory testing berbasis charter.

---

## Slide 6 — Peta 14 kelas uji, 45 butir (Rizal)

**Kenapa jumlah butir tiap kelas berbeda-beda?**  
Disesuaikan dengan risiko dan jumlah aturan. TC-03 Pengajuan punya 7 butir karena validasinya banyak, termasuk peminjaman siswa. TC-14 Logout cukup 1 butir karena perilakunya sederhana.

**Berapa total eksekusi E2E?**  
45 butir dijalankan di tiga browser, jadi 135 eksekusi. Semuanya Pass, dengan execution rate 100%.

**Apakah urutan eksekusi butir saling bergantung?**  
Sebagian prasyarat memakai hasil kelas sebelumnya, misalnya TC-07 memakai tiket Staf yang tergeser di TC-04-01. Karena itu basis data di-reset (`migrate:fresh --seed`) sebelum setiap browser, sehingga setiap putaran mulai dari kondisi yang sama.

**Apa itu smoke suite?**  
Enam butir alur kritis yang bisa dijalankan terpisah dengan `SUITE=smoke` untuk regresi cepat sebelum menjalankan seluruh 45 butir.

---

## Slide 7 — Decision table: keputusan konflik jadwal (Rizal)

**Tiga kondisi bisa menghasilkan banyak kombinasi. Kenapa hanya enam aturan?**  
Sebagian kombinasi tidak relevan. Kalau tidak bentrok, Hak Veto dan skor SAW tidak berpengaruh, jadi cukup satu aturan. Kalau Hak Veto berlaku, skor SAW tidak dihitung. Kombinasi yang hasilnya sama digabung.

**Bagaimana kalau kedua tiket sama-sama punya Hak Veto?**  
Tiket baru yang menang. Aturan R2 diperiksa lebih dulu: tiket baru dengan Hak Veto langsung disetujui dan menolak semua tiket yang beririsan, termasuk tiket lama yang juga punya Hak Veto. Aturan R3 hanya berlaku bila tiket barunya tidak punya Hak Veto.

**Apa yang terjadi pada pemilik tiket yang tergeser?**  
Tiketnya berubah menjadi rejected dan pemiliknya menerima notifikasi di aplikasi. Sebelumnya notifikasi ini tidak dikirim. Itu defect D-04, kini diuji di TC-07-01.

**Bagaimana menguji aturan seri (R6)?**  
Dua tiket dengan jabatan, urgensi, dan lead time yang sama menghasilkan skor yang sama. Hasil yang diharapkan: tiket yang diajukan lebih dulu tetap menang dan tiket baru ditolak.

**Apa itu "beririsan" dalam konteks jadwal?**  
Dua tiket di aset dan tanggal yang sama dengan rentang jam yang tumpang tindih. Jam 08.00–10.00 dan 10.30–12.00 tidak beririsan, sedangkan 09.00–11.00 beririsan dengan keduanya.

---

## Slide 8 — Boundary value analysis (Rizal)

**Kenapa menguji tiga titik di setiap batas?**  
Kesalahan batas biasanya berupa salah operator, misalnya `>` tertukar dengan `>=`. Dengan menguji x−1, x, dan x+1, kesalahan itu pasti terlihat di salah satu titik.

**Bagaimana menguji lead time tanpa menunggu hari berganti?**  
Tanggal pemakaian dihitung relatif dari hari ini, misalnya hari ini ditambah 3 hari. Fungsi skor lead time juga bisa menerima tanggal pengajuan sebagai parameter, jadi unit test `LeadTimeBoundaryTest` tidak bergantung pada jam komputer.

**Apa yang terjadi setelah 5 kali login gagal?**  
Percobaan ke-6 diblokir sementara. Percobaan ke-4 dan ke-5 masih menampilkan pesan "Email atau password salah".

**Selain tiga contoh di slide, batas apa lagi yang diuji?**  
Total bobot SAW harus tepat 1,00. Total 1,50 ditolak dan total 1,00 disimpan (TC-10). Jam mulai pengajuan untuk hari ini juga tidak boleh sudah lewat. Sebelumnya hal ini lolos, yaitu defect D-08.

---

## Slide 9 — State transition: siklus status tiket (Rizal)

**Kenapa tidak ada status pending?**  
Keputusan dibuat langsung saat tiket diajukan, baik oleh aturan tanpa konflik, Hak Veto, maupun SAW. Karena itu tiket langsung approved atau rejected tanpa menunggu persetujuan manual.

**Bagaimana menguji transisi yang dilarang?**  
Dengan membuka tiket rejected atau canceled dan memastikan form pembatalan tidak muncul (TC-06-03). Di feature test kami juga mengirim request pembatalan langsung dan memastikan ditolak, karena menyembunyikan tombol saja tidak cukup.

**Siapa yang boleh membatalkan tiket?**  
Pemilik tiket untuk tiketnya sendiri, dan Admin untuk semua tiket. Guru dan Staf tidak bisa membatalkan tiket orang lain. Hal ini diuji di TC-06, di feature test, dan di folder otorisasi Newman.

**Selain tiket, apakah ada state transition lain yang diuji?**  
Ada. Notifikasi dari belum dibaca ke sudah dibaca, dan akun pengguna dari aktif ke nonaktif lalu dianonimkan.

---

## Slide 10 — Anatomi satu butir uji: TC-04-03 (Rizal)

**Kenapa memakai tiga tiket, bukan dua?**  
Dengan dua tiket, bug D-02 tidak terlihat. Bug ini baru muncul saat tiket baru bentrok dengan dua tiket lama yang tidak saling bentrok. Aplikasi lama menolak mereka sebagai satu kelompok, padahal keputusan harus per pasangan yang beririsan.

**Kenapa B kalah padahal bentrok dengan dua tiket?**  
B diajukan Staf untuk Ekskul, jadi jabatan dan urgensinya lebih rendah daripada A dan C yang untuk Ujian. Skor SAW B lebih rendah, sehingga B ditolak dan A serta C tetap approved.

**Bagaimana tangkapan layar diambil?**  
Playwright mengambilnya otomatis di akhir setiap butir, lalu skrip menyimpannya bersama status di `results.json`. Di CI, tangkapan layar diunggah sebagai artefak.

**Bagaimana kalau test gagal karena skrip, bukan karena aplikasi?**  
Setiap kegagalan didiagnosis dulu: bug aplikasi, kesalahan skrip, atau masalah lingkungan. Contohnya, pesan error sempat terbaca kosong karena selektor CSS salah (`text-red-500` padahal seharusnya `text-rose-500`). Itu kesalahan skrip, jadi skripnya diperbaiki dan test dijalankan ulang dari basis data bersih.

---

## Slide 11 — Postman/Newman: alur berantai di level API (Dimas)

**Aplikasi ini berbasis halaman web, bukan REST API. Kenapa diuji dengan Postman?**  
Postman tetap bisa mengirim request HTTP biasa ke halaman Laravel dan memeriksa kode status, redirect, dan isi respons. Lapis ini lebih cepat dari browser dan cocok untuk otorisasi dan validasi negatif.

**Bagaimana menangani token CSRF?**  
Sebelum setiap POST, ambil halaman form terlebih dahulu, ekstrak `_token`, lalu kirim bersama request. Kami sempat mendapat error 419 saat logout karena token berganti setelah login. Solusinya mengambil token baru dari halaman yang sudah terautentikasi.

**Apa isi folder otorisasi dengan 41 assertion?**  
Setiap peran mencoba membuka halaman yang bukan haknya, misalnya Guru membuka halaman admin, dan respons harus ditolak. Peran yang berhak harus diterima.

**Bagaimana Newman dijalankan?**  
Dari baris perintah dengan koleksi dan environment yang berisi `{{base_url}}`, sehingga URL tidak ditulis langsung di request. Newman juga berjalan di pipeline CI.

---

## Slide 12 — Skenario kinerja dan keamanan (Dimas)

**Kenapa targetnya 25 pengguna serentak?**  
Angka ini ditetapkan di SRS sebagai beban normal (NFR-PERF-01). Stress test dinaikkan ke 50 dan 100 untuk mencari titik patah di atas angka itu.

**Apa yang dilakukan setiap pengguna virtual di JMeter?**  
Membuka login, login dengan akun dari CSV, membuka dashboard, daftar peminjaman, form pengajuan, lalu logout, dengan jeda 1 sampai 3 detik. Satu pengguna virtual tambahan mengirim pengajuan sungguhan.

**Bagaimana hasil stress test?**  
Di 50 pengguna, p95 sudah 5,36 detik. Di 100 pengguna, error 3,41 persen berupa timeout, bukan error server 500. Setelah beban turun ke 10 pengguna, p95 kembali 0,96 detik dengan error 0 persen. Artinya aplikasi melambat secara wajar, tidak crash, dan pulih sendiri.

**Apa hasil soak test?**  
Memori stabil dan error 0 persen selama 10 menit, jadi tidak ada kebocoran memori. Namun p95-nya 2,61 detik karena lonjakan di menit 7 sampai 9, saat proses lain di laptop merebut CPU. Hasil ini tetap kami catat sebagai gagal untuk waktu respons.

**Temuan apa saja dari OWASP ZAP?**  
Pada pemindaian pertama ada satu alert High berupa SQL injection, yang kami verifikasi sebagai false positive: alert itu menyebut SQLite padahal basis datanya MariaDB, dan kodenya memakai parameter binding. Alert Medium berupa header keamanan yang belum dipasang (CSP, anti-clickjacking) dan skrip CDN tanpa SRI. ZAP juga memicu error 500 lewat null byte (D-12). Setelah perbaikan dan retest, tidak ada alert High. Medium yang tersisa hanya CSP yang masih mengizinkan `unsafe-inline`.

**Apakah aman memindai aplikasi dengan ZAP?**  
Pemindaian hanya dilakukan pada instance lokal milik sendiri dengan data demo. Area Admin dan Kepala Sekolah sengaja tidak dipindai aktif agar scan tidak menghapus data atau akun.

---

## Slide 13 — Hasil eksekusi skenario (Dimas)

**Kenapa kinerja hanya lulus bersyarat?**  
p95 seluruh run 1,73 detik, di bawah target 2 detik. Namun di fase puncak p95 menjadi 2,02 detik, dan `POST /login` p95-nya 2,66 detik. Karena ada bagian yang melewati batas, kami tidak menyatakannya lulus penuh.

**Kenapa login paling lambat?**  
Password diverifikasi dengan bcrypt cost 12. Satu verifikasi memakan sekitar 0,54 detik CPU di laptop uji. Ini konsekuensi pengamanan yang benar. Basis data bukan penyebabnya, karena CPU MariaDB hanya 1 sampai 5 persen.

**Apakah angka kinerja ini mewakili server produksi?**  
Tidak. Pengujian dijalankan di laptop 2 core yang sebelum uji sudah 45 sampai 75 persen sibuk, dan JMeter berjalan di mesin yang sama. Jadi angka ini batas bawah. Rekomendasinya uji ulang di server tersendiri.

**Coverage baris 95,70 persen. Apakah berarti hampir semua kemungkinan sudah diuji?**  
Belum. Coverage branch 88,71 persen dan coverage path baru 48,71 persen. Hampir semua baris pernah dijalankan, tetapi baru separuh kombinasi jalur kondisi yang teruji, terutama di validasi pengajuan dan dashboard.

**Bagaimana memastikan defect yang Closed benar-benar sudah selesai?**  
Setiap defect Closed punya test yang dulu gagal dan sekarang lulus, misalnya D-03 di `ConflictResolutionTest` dan TC-04-01. Test itu ikut dijalankan di setiap regresi.

**Bagaimana pembagian severity 14 defect?**  
1 Critical (D-03), 3 High (D-01, D-02, D-06), 6 Medium, dan 4 Low. D-06 adalah aset yang dihapus ikut menghapus riwayat tiketnya, dan kini diperbaiki dengan soft delete.

---

## Slide 14 — Bug yang ditangkap oleh skenario (Dimas)

**Kenapa D-03 hanya muncul di SQLite?**  
Query konflik membandingkan nilai tanggal-jam dengan string tanggal. Di MariaDB perbandingan itu berjalan, tetapi SQLite menyimpan tanggal sebagai teks sehingga nilainya tidak pernah cocok. Akibatnya dua tiket di slot yang sama sama-sama disetujui. Perbaikannya memakai `whereDate`.

**Kenapa bug D-03 tidak tertangkap unit test?**  
Karena unit test tidak memakai basis data. Bug ini ada di query, jadi baru terlihat di feature test yang memakai basis data nyata.

**Apa itu uji monotonisitas pada D-01?**  
Uji sifat: kalau dua tiket identik kecuali satu diajukan lebih awal, tiket yang lebih awal tidak boleh mendapat skor lebih rendah. Uji ini tidak membutuhkan angka pasti, hanya arah perubahan, sehingga bisa menangkap salah tipe kriteria.

**Dari mana defect ditemukan, apakah semuanya dari test otomatis?**  
Tidak. Sebagian besar ditemukan lewat analisis kode saat merancang skenario. D-03 ditemukan oleh PHPUnit, D-10 oleh exploratory testing, dan D-12 serta D-14 oleh OWASP ZAP.

---

## Slide 15 — Kesimpulan: keputusan Go/No-Go (Dimas)

**Kenapa D-11 tidak diperbaiki sebelum presentasi?**  
Prioritasnya Low dan hanya berdampak bila banyak pengguna di jaringan sekolah melihat kalender, yaitu nama peminjam lain terlihat. Untuk pemakaian lokal hal ini belum menjadi masalah. Karena itu perbaikannya kami jadikan syarat GO bersyarat.

**Apa yang dibutuhkan agar status NO-GO untuk server publik berubah?**  
CSP tanpa `unsafe-inline` (TD-09), HTTPS, uji kinerja di server sebenarnya, dan active scan ZAP penuh untuk semua peran.

**Berapa lama regresi penuh?**  
Sekitar 16 menit untuk seluruh lapis termasuk E2E di tiga browser. Karena itu regresi bisa dijalankan setiap ada perubahan.

**Kalau diberi waktu tambahan, apa yang akan diuji berikutnya?**  
Pengajuan bersamaan pada slot yang sama untuk menguji penguncian baris di MySQL, pengiriman email SMTP, soak test 30 menit, dan test tambahan untuk menaikkan coverage path di validasi pengajuan.

**Apa pelajaran terbesar dari pengujian ini?**  
Bug paling berbahaya justru ada di logika keputusan yang terlihat benar saat dicoba manual. Bug itu baru tertangkap dengan teknik desain uji yang sistematis dan test di beberapa lapis.
