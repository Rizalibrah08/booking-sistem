# Pengujian HTTP/Service MBS Booking dengan Postman + Newman

Koleksi ini menguji lapis HTTP aplikasi Laravel 12 **MBS Booking**. Materi acuannya
Pertemuan 5, Otomatisasi API dengan Postman: environment, pre-request script,
tests script, Collection Runner, dan test chaining.

> **Catatan penting:** MBS Booking adalah aplikasi *server-rendered* (Blade) dan
> **tidak memiliki REST API JSON**. Karena itu, lapis "API/service" diuji melalui
> endpoint HTTP aplikasi web: request `GET`/`POST` biasa, form `x-www-form-urlencoded`,
> cookie sesi, dan token CSRF. Hasilnya diperiksa lewat status code (200/302/403/404/419),
> header (`Location`, `Content-Type`, `Content-Disposition`), dan isi HTML/CSV.

## Isi folder

| File | Keterangan |
|------|------------|
| `MBS_Booking.postman_collection.json` | Koleksi Postman v2.1 dengan 9 folder dan 90 request (folder 06–08 untuk demo) |
| `Lokal-Dev.postman_environment.json` | Environment `MBS Booking - Demo`: `base_url`, akun uji, dan variabel kosong untuk token/ID |
| `README.md` | Dokumen ini |

Laporan hasil eksekusi tersimpan di `docs/hasil-uji/api/`:
`newman-report.html` (htmlextra), `newman-report.json` (body respons dikosongkan supaya
ukurannya kecil), dan `newman-cli.txt`.

### Struktur koleksi

| Folder | Skenario |
|--------|----------|
| `00 Smoke` | `GET /up` = 200; `GET /login` = 200 dan berisi form; `GET /dashboard` tanpa login = 302 ke `/login` |
| `01 Auth` | Ambil `_token`, login guru valid → 302 `/dashboard`, logout, login dengan password salah → 302 `/login`, lalu halaman login menampilkan "Email atau password salah" |
| `02 Otorisasi` | Guru membuka `/admin/dashboard` → 403; kepsek membuka `/admin/users` → 403 |
| `03 Chaining Peminjaman (CRUD-like)` | Create (`POST /peminjamans`) → Read (Approved, `#TKT-xxxx`) → Update (`PUT …/cancel` lewat `_method`) → Read (Canceled) |
| `04 Validasi Negatif` | `jam_selesai < jam_mulai` dan form kosong → 302 kembali ke form beserta pesan error; dicek juga bahwa tidak ada tiket yang tercipta |
| `05 Ekspor` | Admin → `GET /admin/peminjamans/export?dari=..&sampai=..` → 200, `text/csv`, `attachment`, kolom "Tiket", dan tiket dari folder 03 ikut terekspor; rentang tanggal terbalik → 302 |
| `06 DEMO Hak Veto Kepsek + Notifikasi` | Guru (Rizal) memesan Ruang Rapat H+7 08:00–10:00 → Approved. Kepsek memesan slot yang sama → Approved lewat Hak Veto, tiket guru otomatis Rejected, dan guru menerima notifikasi "Tiket #TKT-xxxx Anda ditolak". Di akhir tiket kepsek dibatalkan supaya slot kosong lagi |
| `07 DEMO Kepemilikan Tiket (IDOR)` | Guru lain (Siti) membuka tiket Rizal dari folder 06 lewat URL langsung → 403; ID yang tidak ada → 404 |
| `08 DEMO CRUD Aset (Admin)` | Admin menambah aset → tampil di daftar → status diubah ke maintenance → aset tidak muncul di form peminjaman dan pengajuan dengan aset itu ditolak → aset dihapus dan hilang dari daftar |

Setiap folder berdiri sendiri: login di awal, logout di akhir. Variabel `kode_tiket`
dari folder 03 dipakai lagi di folder 05 bila tersedia.

## Panduan demo (folder 06–08)

Urutan yang enak untuk presentasi: buka setiap request, klik **Send**, lalu tunjukkan
tab **Test Results** dan **Body → Preview**.

1. **06 Hak Veto.** Tunjukkan tiket guru masih *Approved* (langkah 5–6), lalu kepsek
   memesan slot yang sama dan mendapat flash "langsung disetujui (Hak Veto)". Setelah guru
   login lagi, tiket yang sama berubah menjadi *Rejected* dan halaman `/notifikasi`
   memuat pesan penolakannya. Bagian ini membuktikan aturan bisnis utama di lapis HTTP.
2. **07 IDOR.** Variabel `{{id_tiket_guru}}` dari folder 06 dipakai oleh akun lain dan
   server menjawab 403. Folder ini butuh folder 06 dijalankan lebih dulu.
3. **08 CRUD Aset.** Nama aset dibuat unik per run (`Aset Demo Postman <timestamp>`).
   ID aset diambil dari link *Edit* di halaman daftar, lalu dipakai untuk edit dan hapus.

Folder 06 dan 08 membersihkan datanya sendiri, jadi demo bisa diulang tanpa
`migrate:fresh`. Semua folder demo sudah dijalankan dua kali berturut-turut di database
yang sama dan seluruh assertion lulus.

## Variabel environment

| Variabel | Nilai awal | Diisi oleh |
|----------|-----------|-----------|
| `base_url` | `http://127.0.0.1:8000` | Pengguna (bisa ditimpa dengan `--env-var`) |
| `email_admin`, `email_kepsek`, `email_guru`, `email_guru2`, `password` | akun demo dari seeder | – |
| `asset_id` | `5` (Lapangan Futsal) | – |
| `csrf_token` | kosong | Tests script (ekstraksi dari HTML) |
| `tgl_pakai`, `dari`, `sampai` | kosong | Pre-request script (tanggal dinamis) |
| `id_peminjaman`, `kode_tiket` | kosong | Tests script `POST /peminjamans` (dari header `Location`) |
| `asset_id_veto` | `3` (Ruang Rapat) | – (aset untuk demo Hak Veto) |
| `tgl_veto` | kosong | Pre-request script folder 06 (H+7 WIB) |
| `id_tiket_guru`, `kode_tiket_guru`, `id_tiket_veto` | kosong | Tests script folder 06 (dari header `Location`) |
| `nama_aset_demo`, `id_aset_demo` | kosong | Pre-request/tests script folder 08 |

Tidak ada URL yang ditulis langsung di request. Semua request memakai `{{base_url}}`.
Pre-request script di tingkat koleksi menghentikan eksekusi bila `base_url` belum di-set.

## Cara menjalankan

### Persiapan server

Jalankan request terhadap database yang baru di-seed. Status Approved di folder 03
mengandaikan jadwal Lapangan Futsal pada H+5 pukul 13:00–15:00 masih kosong. Tiket
yang dibuat koleksi ini dibatalkan di akhir chaining, jadi koleksi aman dijalankan
berulang kali.

```bash
php artisan migrate:fresh --seed
php artisan serve            # http://127.0.0.1:8000, default environment "MBS Booking - Demo"
```

### Postman GUI (Collection Runner)

1. **Import** kedua file JSON di folder ini.
2. Pilih environment **MBS Booking - Demo** di pojok kanan atas, lalu sesuaikan `base_url` bila perlu.
3. Klik kanan koleksi → **Run collection** → biarkan urutan apa adanya → **Run**.
   Satu folder juga bisa dijalankan sendiri dengan cara yang sama.
4. Pengaturan *Automatically follow redirects* tidak perlu diubah. Request yang
   memeriksa 302 sudah menyetel `followRedirects: false` di tab **Settings** masing-masing.
5. Pastikan cookie untuk `127.0.0.1` tidak diblokir (Cookies → Manage Cookies).
   Sesi Laravel bergantung pada cookie jar.

### Newman CLI

```bash
npm install newman newman-reporter-htmlextra      # pasang lokal (tidak perlu global)

npx newman run tests/postman/MBS_Booking.postman_collection.json \
  -e tests/postman/Lokal-Dev.postman_environment.json \
  --env-var base_url=http://127.0.0.1:8125 \
  -r cli,json,htmlextra \
  --reporter-json-export docs/hasil-uji/api/newman-report.json \
  --reporter-htmlextra-export docs/hasil-uji/api/newman-report.html
```

Gunakan `--env-var base_url=...` untuk menunjuk server lain tanpa mengubah file
environment. Newman keluar dengan kode `1` bila ada assertion yang gagal, sehingga
perintah ini bisa langsung dipasang di CI.

## Penanganan CSRF dan cookie

* **Cookie sesi.** Postman dan Newman menyimpan `Set-Cookie` di *cookie jar* lalu
  mengirimkannya kembali pada request berikutnya ke host yang sama. Karena itu login
  cukup dilakukan sekali per folder.
* **Token CSRF.** Laravel menolak `POST`/`PUT` yang tidak membawa `_token` yang cocok
  dengan sesi, dengan status **419 Page Expired**. Tests script di tingkat koleksi
  mengambil token dari setiap respons HTML, yaitu dari `<input name="_token" value="…">`
  atau `<meta name="csrf-token" content="…">`, lalu menyimpannya dengan
  `pm.environment.set('csrf_token', …)`. Form berikutnya mengirim `_token={{csrf_token}}`.
* **Token baru setelah login.** Laravel meregenerasi sesi dan token CSRF ketika login
  berhasil. Itu sebabnya setiap login diikuti `GET` ke halaman terautentikasi
  (`/dashboard` atau `/admin/dashboard`) untuk mengambil token yang baru. Tanpa langkah
  ini, `POST /logout` gagal dengan 419. Kegagalan ini sempat muncul saat penyusunan
  dan disebabkan oleh skrip, bukan oleh bug aplikasi.
* **Method spoofing.** Form HTML hanya mengenal GET dan POST. `PUT /peminjamans/{id}/cancel`
  dikirim sebagai `POST` dengan field `_method=PUT`.
* **Redirect.** Request yang memeriksa 302 memakai `protocolProfileBehavior.followRedirects = false`
  supaya status dan header `Location` bisa diperiksa. Validasi yang gagal dibuktikan
  dalam dua langkah: 302 kembali ke form, lalu `GET` form untuk membaca pesan error yang
  disimpan di sesi (flash).
* **Sandbox Postman** tidak menyediakan kelas `URL`. Path dari header `Location` diambil
  dengan fungsi kecil `pathOf()` yang ditulis di dalam script.

## Test chaining: mengapa `{{id_peminjaman}}` lebih baik daripada ID manual

`POST /peminjamans` tidak mengembalikan JSON. ID tiket baru hanya muncul di header
`Location: …/peminjamans/{id}`. Tests script mengambil angka itu dengan regex, lalu
menyimpannya:

```js
const m = pathOf(pm.response.headers.get('Location')).match(/^\/peminjamans\/(\d+)$/);
pm.environment.set('id_peminjaman', m[1]);
pm.environment.set('kode_tiket', '#TKT-' + m[1].padStart(4, '0'));
```

Langkah berikutnya (`GET /peminjamans/{{id_peminjaman}}`, `PUT …/{{id_peminjaman}}/cancel`)
memakai variabel tersebut. Cara ini lebih baik daripada menulis `/peminjamans/1` secara manual karena:

1. **ID ditentukan server.** Nilai auto-increment berbeda tergantung isi database,
   jumlah run sebelumnya, dan siapa yang memakai server. ID yang ditulis manual hanya
   benar pada satu kondisi database.
2. **Koleksi bisa dijalankan ulang.** Setiap run membuat tiket baru dengan ID baru,
   dan semua langkah otomatis menunjuk tiket tersebut. Ini sudah dicoba: run kedua
   tanpa reset database tetap lulus semua.
3. **Langkah benar-benar saling bergantung.** Bila Create gagal, misalnya validasi
   menolak, `id_peminjaman` tidak terisi. Langkah Read dan Update ikut gagal dengan
   pesan yang jelas, sehingga tidak diam-diam menguji tiket milik orang lain.
4. **Tanpa hardcode, sama seperti `base_url`.** Tanggal pakai juga dihitung di
   pre-request script (H+5 WIB), jadi koleksi tidak kedaluwarsa karena tanggal yang ditulis mati.

## Membaca kegagalan dari status code

| Status | Arti dalam aplikasi ini |
|--------|-------------------------|
| 200 | Halaman atau berkas berhasil dikirim |
| 302 → `/login` | Belum login, atau baru saja logout |
| 302 → halaman sebelumnya | Validasi gagal; pesan error ada di sesi |
| 302 → `/peminjamans/{id}` | Tiket berhasil dibuat atau diubah |
| 403 | Sudah login tetapi peran tidak berhak |
| 404 | ID tidak ada, sering karena `{{id_peminjaman}}` kosong akibat langkah Create gagal |
| 419 | Token CSRF atau sesi tidak cocok; biasanya kesalahan skrip, bukan bug aplikasi |
| 5xx | Error server; tests global `[global] Tidak ada error server` akan gagal |
