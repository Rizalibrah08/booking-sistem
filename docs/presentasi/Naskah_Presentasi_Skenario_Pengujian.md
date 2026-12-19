# Naskah Presentasi: Skenario Pengujian MBS Booking

Durasi target: sekitar 18–20 menit (±1–1,5 menit per slide), ditambah sesi tanya jawab.
Teks di dalam *[kurung miring]* adalah petunjuk gerak/aksi, tidak dibacakan.

## Pembagian slide

| Presenter | NIM | Slide | Bagian | Durasi |
|---|---|---|---|---|
| Muhamad Aditya Saputra | 411231139 | 1–5 | Pembukaan, konteks, strategi, kebutuhan ke skenario, teknik desain uji | ±7 menit |
| Muhammad Rizal Ibrahim | 411231196 | 6–10 | Peta kelas uji, decision table, BVA, state transition, anatomi butir uji | ±7,5 menit |
| Dimas Bakti Pratama | 411231134 | 11–15 | API Postman/Newman, kinerja dan keamanan, hasil, bug, kesimpulan | ±7,5 menit |

Serah terima terjadi di akhir slide 5 (Aditya ke Rizal) dan akhir slide 10 (Rizal ke Dimas). Kalimat serah terima sudah ditulis di naskah. Sesi tanya jawab dijawab sesuai bagian masing-masing (lihat bagian Cadangan).

---

## Slide 1 — Pembukaan (±1 menit)

**Presenter: Muhamad Aditya Saputra**

Assalamualaikum warahmatullahi wabarakatuh, selamat pagi/siang Bapak/Ibu dosen dan teman-teman.

Kami dari kelompok pengembang MBS Booking. Saya Muhamad Aditya Saputra, NIM 411231139, bersama Muhammad Rizal Ibrahim, NIM 411231196, dan Dimas Bakti Pratama, NIM 411231134. Hari ini kami akan mempresentasikan skenario pengujian untuk aplikasi MBS Booking, yaitu sistem pendukung keputusan peminjaman fasilitas sekolah yang memakai metode SAW dan Hak Veto.

Presentasi ini kami bagi menjadi empat bagian. Pertama, konteks aplikasi yang diuji. Kedua, strategi dan cara skenario disusun. Ketiga, contoh skenario yang paling penting beserta teknik desainnya. Keempat, hasil eksekusi dan keputusan apakah aplikasi layak dipakai. Saya akan membawakan konteks dan strategi, Rizal menjelaskan skenario inti dan teknik desainnya, lalu Dimas menyampaikan pengujian API, non-fungsional, hasil, dan kesimpulan. Seluruh data pengujian yang kami tampilkan diambil pada 28 November 2026.

*[Transisi]* Kita mulai dari objek yang diuji.

---

## Slide 2 — Konteks: objek uji dan aturan keputusannya (±1,5 menit)

**Presenter: Muhamad Aditya Saputra**

MBS Booking dipakai oleh empat peran. *[Tunjuk kolom kiri]* Admin mengelola aset, akun, bobot SAW, dan jejak audit. Kepala Sekolah mengelola aset dan semua tiket. Keduanya punya Hak Veto. Guru bisa mengajukan dan membatalkan tiket, sekaligus menjadi penanggung jawab peminjaman oleh siswa. Staf hanya bisa mengajukan dan membatalkan tiketnya sendiri.

*[Tunjuk kolom kanan]* Bagian yang paling berisiko adalah ketika dua pengajuan meminta ruangan yang sama di jam yang sama. Di situ aplikasi mengambil keputusan otomatis dengan skor SAW dari tiga kriteria. C1 Jabatan berbobot 0,40, C2 Urgensi kegiatan berbobot 0,35, dan C3 Lead time, yaitu seberapa jauh hari pengajuan dari hari pemakaian, berbobot 0,25. Ketiganya kriteria benefit, artinya nilai lebih besar lebih baik. Kalau skornya seri, pengaju pertama yang menang.

Karena keputusan inilah yang menentukan siapa boleh memakai ruangan, sebagian besar skenario pengujian kami fokuskan di area ini.

*[Transisi]* Lalu bagaimana pengujiannya disusun?

---

## Slide 3 — Strategi: piramida pengujian berlapis (±1,5 menit)

**Presenter: Muhamad Aditya Saputra**

Kami tidak hanya menguji lewat browser. Strateginya mengikuti piramida pengujian.

*[Tunjuk piramida dari bawah ke atas]* Di dasar ada 61 unit test PHPUnit, yang menguji fungsi kecil seperti perhitungan skor SAW. Di atasnya 47 feature test yang menguji alur di aplikasi dengan basis data. Lalu 43 request API yang dijalankan dengan Postman dan Newman. Di puncak ada 45 butir uji end-to-end di browser, dan semuanya dijalankan di tiga browser.

Logikanya: makin ke bawah, test makin cepat dan murah dijalankan, jadi jumlahnya paling banyak. Makin ke atas, test makin mirip cara pengguna sebenarnya memakai aplikasi, tetapi lebih lambat.

*[Tunjuk kuadran di kanan]* Kami juga memastikan keempat kuadran pengujian agile terisi. Q1 dan Q2 sudah tercakup oleh test otomatis tadi. Q3 diisi lewat exploratory testing, dan Q4 lewat uji kinerja dengan JMeter dan uji keamanan dengan OWASP ZAP.

*[Transisi]* Selanjutnya, dari mana skenario-skenario ini berasal.

---

## Slide 4 — Dari kebutuhan ke skenario (±1,5 menit)

**Presenter: Muhamad Aditya Saputra**

Setiap skenario punya jejak yang jelas ke kebutuhan. Alurnya lima langkah.

*[Tunjuk langkah 1–5 berurutan]* Pertama, kebutuhan fungsional dan non-fungsional ditulis di SRS dan masing-masing diberi ID. Kedua, untuk setiap kebutuhan kami memilih teknik desain uji yang cocok. Ketiga, dari situ terbentuk 14 kelas uji, TC-01 sampai TC-14. Keempat, setiap kelas dipecah menjadi butir uji, totalnya 45, masing-masing berisi data, langkah, dan hasil yang diharapkan. Kelima, butir uji dieksekusi, sebagian besar otomatis, dan hasilnya disertai bukti tangkapan layar serta status Pass atau Fail.

*[Tunjuk kotak contoh jejak]* Contohnya: kebutuhan FR-43 tentang Hak Veto diuji dengan teknik decision table, masuk ke kelas TC-05, salah satu butirnya TC-05-01 yaitu Kepala Sekolah mengambil slot yang sudah dipesan Guru, dan hasilnya Pass dengan bukti.

Dengan jejak seperti ini, dosen atau pemilik produk bisa menelusuri dari kebutuhan sampai bukti, dan sebaliknya.

*[Transisi]* Langkah kedua tadi menyebut teknik desain uji. Ini teknik yang kami pakai.

---

## Slide 5 — Enam teknik desain uji (±1,5 menit)

**Presenter: Muhamad Aditya Saputra**

Ada enam teknik.

*[Baris atas]* Equivalence partitioning membagi masukan ke kelompok yang perilakunya sama. Misalnya login yang benar, password salah, dan form kosong dianggap tiga kelas berbeda, cukup diuji satu wakil per kelas.

Boundary value analysis menguji tepat di sekitar batas, karena di situlah bug paling sering muncul. Contohnya percobaan login ke-5 dan ke-6, password 7 dan 8 karakter, serta lead time H-3 dan H-7.

Decision table dipakai untuk aturan yang melibatkan banyak kondisi sekaligus, seperti konflik jadwal: ada bentrok atau tidak, siapa yang punya Hak Veto, dan siapa skornya lebih tinggi.

*[Baris bawah]* State transition menguji perubahan status tiket, termasuk perubahan yang seharusnya tidak boleh terjadi.

Pairwise menghemat jumlah test. Kombinasi jabatan, urgensi, dan lead time totalnya 36, tetapi dengan pairwise cukup 12 kombinasi dan setiap pasangan nilai tetap teruji.

Terakhir, data-driven dan BDD. Kasus SAW disimpan di berkas CSV sehingga mudah ditambah, dan skenario ditulis dalam format Given-When-Then supaya bisa dibaca orang non-teknis.

*[Serah terima]* Hasil penerapan teknik-teknik ini berupa peta skenario, dan bagian itu akan dilanjutkan oleh Rizal. Silakan, Rizal.

---

## Slide 6 — Peta 14 kelas uji, 45 butir (±1 menit)

**Presenter: Muhammad Rizal Ibrahim**

Terima kasih, Aditya. Skenario black-box dikelompokkan ke 14 kelas uji dengan total 45 butir. Warnanya menunjukkan kelompok fungsi: akses dan akun, peminjaman dan keputusan, administrasi, serta tampilan.

*[Tunjuk TC-03 sampai TC-07]* Perhatikan kelompok peminjaman dan keputusan, dari TC-03 sampai TC-07: pengajuan, konflik dan SAW, Hak Veto, pembatalan, dan notifikasi. Isinya 19 dari 45 butir, kelompok paling besar. Ini disengaja, karena kesalahan di area ini langsung berdampak ke jadwal kegiatan sekolah.

*[Transisi]* Kita lihat skenario intinya lebih dekat.

---

## Slide 7 — Decision table: keputusan konflik jadwal (±2 menit)

**Presenter: Muhammad Rizal Ibrahim**

Ini inti dari seluruh skenario. Ada tiga kondisi: apakah jadwal bentrok, siapa yang memegang Hak Veto, dan bagaimana perbandingan skor SAW. Kombinasinya menghasilkan enam aturan.

*[Tunjuk baris per baris]*
- R1: tidak bentrok, tiket baru langsung disetujui.
- R2: bentrok, dan tiket baru diajukan pemegang Hak Veto. Tiket baru disetujui, tiket lama ditolak, dan pemiliknya mendapat notifikasi.
- R3: bentrok, tetapi Hak Veto ada di tiket lama. Tiket baru ditolak.
- R4: bentrok tanpa Hak Veto, skor tiket baru lebih tinggi. Tiket baru disetujui.
- R5: skor tiket baru lebih rendah. Tiket baru ditolak dan skornya ditampilkan agar pengaju tahu alasannya.
- R6: skornya seri. Pengaju pertama menang.

Setiap aturan punya minimal satu butir uji, terlihat di kolom paling kanan.

*[Tunjuk catatan di bawah tabel]* Aturan R4 punya detail penting: tiket baru yang menang hanya boleh menolak tiket yang benar-benar beririsan waktunya. Sebelum diperbaiki, aplikasi ikut menolak tiket lain yang sebenarnya tidak bentrok. Itulah defect D-02, dan butir TC-04-03 dibuat khusus dengan tiga tiket yang bertumpuk sebagian untuk menangkapnya.

*[Transisi]* Teknik kedua yang paling banyak menemukan bug adalah analisis nilai batas.

---

## Slide 8 — Boundary value analysis (±1,5 menit)

**Presenter: Muhammad Rizal Ibrahim**

Prinsipnya, untuk setiap batas x kami menguji x minus 1, x, dan x plus 1.

*[Kolom kiri]* Login dibatasi 5 percobaan gagal. Percobaan ke-4 dan ke-5 masih menampilkan pesan salah, percobaan ke-6 harus diblokir.

*[Kolom tengah]* Panjang password minimal 8 karakter. Password 7 karakter ditolak, 8 dan 9 diterima.

*[Kolom kanan]* Untuk SAW, skor lead time berubah di dua titik, H-3 dan H-7. Jadi kami menguji H-2, H-3, dan H-4, lalu H-6, H-7, dan H-8. Hasil yang diharapkan: H-2 skor 1, H-3 sampai H-6 skor 2, H-7 ke atas skor 3.

Pengujian di kriteria lead time inilah yang menemukan defect D-01, yang nanti dijelaskan Dimas di slide 14.

*[Transisi]* Berikutnya, status tiket.

---

## Slide 9 — State transition: siklus status tiket (±1,5 menit)

**Presenter: Muhammad Rizal Ibrahim**

Tiket punya tiga status: approved, rejected, dan canceled.

*[Ikuti panah di diagram]* Pengajuan baru langsung approved kalau menang atau tidak bentrok, dan langsung rejected kalau kalah skor SAW atau kalah Hak Veto. Tiket yang sudah approved bisa berpindah ke dua status: canceled kalau dibatalkan oleh pemiliknya atau Admin, atau rejected kalau tergeser oleh tiket lain yang menang. Dalam kasus kedua, pemiliknya wajib diberi notifikasi. Rejected dan canceled adalah status akhir.

*[Tunjuk kotak transisi yang dilarang]* Yang sering terlupa justru transisi terlarang. Tiket yang sudah rejected atau canceled tidak boleh dibatalkan lagi. Di aplikasi, form pembatalan untuk tiket seperti itu tidak boleh muncul, dan ini diuji di TC-06-03. Sebelum diperbaiki, membatalkan tiket yang sudah ditolak bisa menimpa alasan penolakan aslinya. Itu defect D-05.

*[Transisi]* Sekarang saya tunjukkan seperti apa satu butir uji secara lengkap.

---

## Slide 10 — Anatomi satu butir uji: TC-04-03 (±1,5 menit)

**Presenter: Muhammad Rizal Ibrahim**

Ini butir TC-04-03, butir yang menangkap defect D-02 tadi.

*[Baca kolom kiri dari atas]* Kebutuhannya FR-45 sampai FR-50 tentang konflik SAW. Tekniknya decision table, aturan R4. Kondisi awalnya: ada tiket A jam 08.00 sampai 10.00 dan tiket C jam 10.30 sampai 12.00, keduanya untuk Ujian dan sudah approved, di Lapangan Futsal tujuh hari lagi. A dan C tidak saling bentrok.

Langkahnya: seorang Staf mengajukan tiket B jam 09.00 sampai 11.00 untuk Ekskul. B bentrok dengan A dan juga dengan C.

Hasil yang diharapkan: hanya B yang ditolak, A dan C tetap approved. Hasil aktualnya sama, B dengan nomor 8 ditolak, A nomor 6 dan C nomor 7 tetap approved. Statusnya Pass di Chromium, Firefox, dan WebKit.

*[Tunjuk tangkapan layar]* Tangkapan layar di kanan diambil otomatis oleh Playwright saat test berjalan. Terlihat tiket B ditolak oleh SAW dengan dua konflik terdeteksi.

*[Serah terima]* Skenario yang sama juga kami uji tanpa browser, dan bagian ini akan dibawakan oleh Dimas. Silakan, Dimas.

---

## Slide 11 — Postman/Newman: alur berantai di level API (±1,5 menit)

**Presenter: Dimas Bakti Pratama**

Terima kasih, Rizal. Di level API, kami memakai Postman dan menjalankannya dengan Newman.

*[Ikuti alur request]* Folder 03 berisi alur berantai. Pertama ambil halaman login untuk mendapatkan token CSRF, lalu login dan diarahkan ke dashboard. Setelah itu ambil form pengajuan untuk token baru, kirim pengajuan, dan simpan id tiket yang dibuat ke variabel. Id itu dipakai untuk membaca tiket, yang statusnya harus Approved, lalu membatalkannya, dan membaca lagi untuk memastikan statusnya sudah Canceled.

Poin pentingnya: setiap POST selalu mengambil token CSRF terbaru lebih dulu, sehingga test meniru perilaku browser asli dan tidak perlu mematikan perlindungan CSRF.

*[Tunjuk grafik]* Grafik ini menunjukkan jumlah assertion per folder. Yang terbanyak ada di otorisasi, 41 assertion, untuk memastikan setiap peran hanya bisa mengakses yang menjadi haknya. Totalnya 43 request dan 188 assertion, tidak ada yang gagal.

*[Transisi]* Selain fungsi, kami juga menguji kebutuhan non-fungsional.

---

## Slide 12 — Skenario kinerja dan keamanan (±1,5 menit)

**Presenter: Dimas Bakti Pratama**

Kebutuhan non-fungsional kami tulis dalam bentuk yang bisa diukur. *[Tunjuk kutipan]* Contohnya: sistem harus menyelesaikan request kurang dari 2 detik untuk persentil ke-95 saat 25 pengguna aktif, dengan tingkat error di bawah 1 persen.

*[Tunjuk grafik kiri]* Untuk kinerja kami memakai JMeter. Grafik ini adalah load profile-nya: jumlah pengguna virtual naik bertahap sampai 25, ditahan beberapa menit, lalu turun. Setelah itu dilanjutkan stress test dari 25 ke 50 lalu 100 pengguna untuk mencari titik patahnya, dan soak test 20 pengguna selama 10 menit untuk melihat stabilitas.

*[Tunjuk kolom kanan]* Untuk keamanan kami memakai OWASP ZAP, dalam tiga tahap. A, pemindaian sebagai tamu: spider, passive scan, lalu active scan. B, pemindaian dengan sesi login Guru. Cookie login disuntikkan, dan URL logout dikecualikan supaya sesinya tidak terputus di tengah pemindaian. R, retest setelah perbaikan untuk memastikan alert yang ditemukan sudah hilang.

*[Transisi]* Lalu, bagaimana hasilnya?

---

## Slide 13 — Hasil eksekusi skenario (±1,5 menit)

**Presenter: Dimas Bakti Pratama**

*[Tunjuk angka satu per satu]* Seluruh skenario fungsional lulus. 108 dari 108 test PHPUnit lulus. 45 dari 45 butir E2E lulus di setiap browser. 188 dari 188 assertion API lulus. Coverage baris kode mencapai 95,70 persen. Untuk kinerja, statusnya lulus bersyarat. Secara keseluruhan p95 saat 25 pengguna adalah 1,73 detik dengan error 0 persen, di bawah target 2 detik. Namun pada fase puncak p95 mencapai 2,02 detik dan transaksi login sedikit melewati 2 detik, sehingga kami tidak menyatakannya lulus penuh. Penyebabnya verifikasi password di PHP, bukan basis data, dan pengujian dijalankan di laptop yang sekaligus menjadi generator beban.

*[Tunjuk bagian defect]* Sepanjang siklus kami menemukan 14 defect: 1 Critical, 3 High, 6 Medium, dan 4 Low. Tiga belas sudah Closed. Setiap defect yang Closed diverifikasi ulang dengan test otomatis, baik retest maupun regresi, jadi tidak hanya dinyatakan selesai. Satu defect masih Open, yaitu D-11 berprioritas Low tentang privasi kalender.

*[Transisi]* Dari 14 defect itu, tiga yang paling berat menunjukkan nilai dari skenario yang kami rancang.

---

## Slide 14 — Bug yang ditangkap oleh skenario (±1,5 menit)

**Presenter: Dimas Bakti Pratama**

Ketiganya ada di area keputusan konflik.

*[Kartu D-03]* D-03, Critical. Deteksi konflik tidak berjalan di SQLite, sehingga dua tiket di slot yang sama bisa sama-sama disetujui. Bug ini tidak terlihat di unit test karena unit test tidak memakai basis data. Ia tertangkap oleh feature test dengan basis data nyata, ConflictResolutionTest, dan butir TC-04-01.

*[Kartu D-01]* D-01, High. Kriteria lead time salah diset sebagai cost, padahal seharusnya benefit. Akibatnya pengaju yang paling awal justru kalah. Ini tertangkap oleh BVA lead time dan uji sifat monotonisitas di SawPairwiseTest, yang memeriksa bahwa mengajukan lebih awal tidak boleh menurunkan skor.

*[Kartu D-02]* D-02, High. Tiket lama yang tidak saling bentrok ikut ditolak saat tiket baru menang. Ini tertangkap oleh decision table aturan R4 dan butir TC-04-03 yang tadi kita lihat.

Ketiga skenario ini sekarang menjadi penjaga. Kalau bug yang sama muncul lagi, test akan langsung gagal.

*[Transisi]* Terakhir, kesimpulan dan keputusan.

---

## Slide 15 — Kesimpulan: keputusan Go/No-Go (±1,5 menit)

**Presenter: Dimas Bakti Pratama**

Keputusan kami dibagi menurut lingkungan pemakaian.

*[Tunjuk tiga kolom]* GO untuk pemakaian lokal di sekolah, karena semua kriteria fungsional dan kualitas sudah terpenuhi. GO bersyarat untuk jaringan sekolah. Syaratnya: perbaiki D-11 tentang privasi kalender, pindahkan aplikasi ke server tersendiri karena dari stress test titik patahnya ada di antara 25 dan 50 pengguna, dan konfigurasi SMTP agar notifikasi email berjalan. NO-GO untuk server publik, karena masih perlu pengetatan Content Security Policy, HTTPS, dan uji ulang penuh.

*[Tunjuk tiga pelajaran di bawah]* Ada tiga pelajaran utama. Pertama, karena skenario diturunkan dari kebutuhan yang ber-ID, setiap hasil bisa ditelusuri. Kedua, teknik desain uji seperti nilai batas dan kombinasi kondisi menemukan bug yang lolos dari uji coba biasa. Ketiga, otomatisasi berlapis membuat regresi penuh di tiga browser selesai dalam sekitar 16 menit, sehingga pengujian ulang bisa dilakukan setiap kali ada perubahan.

Demikian presentasi dari kami. Terima kasih atas perhatiannya, dan kami persilakan jika ada pertanyaan.

---

## Cadangan: antisipasi pertanyaan

Bank pertanyaan yang lebih rinci untuk setiap slide, beserta jawabannya, ada di berkas terpisah `Bank_Pertanyaan_Per_Slide.md` (dan versi PDF-nya).

Pertanyaan dijawab oleh presenter yang membawakan bagian terkait. Nama penjawab yang disarankan tertulis di dalam kurung.

**Kenapa bobot C1 paling besar?** (Aditya)
Bobot ditetapkan bersama pihak sekolah. Jabatan mencerminkan tanggung jawab atas kegiatan, tetapi bobotnya hanya 0,40 sehingga urgensi dan lead time tetap bisa membalik hasil. Admin juga bisa mengubah bobot lewat menu Bobot SAW (TC-10).

**Kenapa pairwise cukup 12 dari 36 kombinasi?** (Aditya)
Sebagian besar bug dipicu oleh interaksi dua faktor. Pairwise menjamin setiap pasangan nilai dari dua kriteria mana pun muncul minimal sekali, dengan jumlah test jauh lebih sedikit.

**Kenapa D-11 dibiarkan Open?** (Dimas)
Prioritasnya Low dan dampaknya hanya relevan bila aplikasi diakses lebih luas dari jaringan lokal. Karena itu perbaikannya menjadi syarat untuk keputusan GO bersyarat.

**Apa bedanya feature test dan E2E?** (Rizal)
Feature test menjalankan request ke aplikasi langsung di dalam PHPUnit tanpa browser, jadi cepat. E2E menjalankan browser sungguhan lewat Playwright, termasuk JavaScript dan tampilan, sehingga lebih lambat tetapi paling mirip pengguna asli.
