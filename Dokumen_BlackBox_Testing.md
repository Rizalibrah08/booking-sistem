# Skenario Black-Box Testing (MBS Booking)

Dokumen ini berisi rancangan dan skenario pengujian *Black-Box* untuk sistem peminjaman aset (MBS Booking). Pengujian ini dirancang untuk mencakup seluruh modul utama dan semua *role user* yang ada di dalam sistem (Admin, Kepsek, Guru, dan Staf).

## 1. Modul Autentikasi (Login & Logout)
**Role User:** Semua (Guest, Admin, Kepsek, Guru, Staf)

| ID | Skenario Pengujian | Parameter Input | Hasil yang Diharapkan |
|---|---|---|---|
| AUTH-01 | Login dengan kredensial valid (Admin) | `email`: admin@mbs.sch.id<br>`password`: password | Berhasil login dan dialihkan ke `/admin/dashboard` |
| AUTH-02 | Login dengan kredensial valid (Kepsek) | `email`: kepsek@mbs.sch.id<br>`password`: password | Berhasil login dan dialihkan ke `/admin/dashboard` |
| AUTH-03 | Login dengan kredensial valid (Guru/Staf) | `email`: rizal@mbs.sch.id<br>`password`: password | Berhasil login dan dialihkan ke `/dashboard` |
| AUTH-04 | Login dengan email tidak terdaftar | `email`: unknown@mbs.sch.id<br>`password`: password | Gagal login, muncul pesan error kredensial tidak cocok. |
| AUTH-05 | Login dengan password salah | `email`: admin@mbs.sch.id<br>`password`: salah123 | Gagal login, muncul pesan error kredensial tidak cocok. |
| AUTH-06 | Melakukan Logout | N/A (Klik tombol Logout) | Sesi berakhir dan pengguna dikembalikan ke halaman `/login`. |

## 2. Modul Manajemen Aset
**Role User:** Admin, Kepsek

| ID | Skenario Pengujian | Parameter Input | Hasil yang Diharapkan |
|---|---|---|---|
| AST-01 | Menambahkan aset baru dengan data valid | `nama_aset`: "Proyektor Epson"<br>`kategori`: "alat"<br>`status`: "tersedia"<br>`is_restricted_for_student`: false | Aset berhasil disimpan, muncul di tabel daftar aset dengan pesan sukses. |
| AST-02 | Menambahkan aset tanpa mengisi nama aset (Kosong) | `nama_aset`: (kosong)<br>`kategori`: "ruangan"<br>`status`: "tersedia" | Gagal menyimpan, sistem memunculkan validasi error "Nama aset wajib diisi." |
| AST-03 | Mengubah status aset menjadi rusak | *Pilih aset ID 1*<br>`status`: "rusak" | Data aset berhasil diperbarui, status berubah di tabel. |
| AST-04 | Menandai aset sebagai "Restricted" untuk siswa | `is_restricted_for_student`: true (dicentang) | Aset terupdate dan terblokir jika nantinya diajukan untuk peminjaman siswa. |
| AST-05 | Menghapus aset tanpa jadwal aktif ke depan | *Klik tombol Hapus pada aset tanpa tiket pending/approved mulai hari ini* | Aset hilang dari daftar (soft delete). Riwayat tiket lamanya tetap tersimpan dan detail tiket masih bisa dibuka. |
| AST-06 | Menghapus aset yang masih punya jadwal aktif | *Klik tombol Hapus pada aset dengan tiket approved di masa depan* | Penghapusan ditolak dengan pesan "Aset ... masih memiliki N jadwal aktif"; aset tetap ada. |

## 3. Modul Manajemen Peminjaman (Admin & Kepsek)
**Role User:** Admin, Kepsek

| ID | Skenario Pengujian | Parameter Input | Hasil yang Diharapkan |
|---|---|---|---|
| APM-01 | Filter data peminjaman di Dashboard/Tabel | `status`: "pending"<br>`tgl_pakai`: "2026-05-20" | Tabel hanya menampilkan data dengan status 'pending' pada tanggal tersebut. |
| APM-02 | Admin membuat peminjaman normal (Tidak Ada Konflik) | `asset_id`: 1 (tersedia)<br>`tgl_pakai`: Hari ini+2<br>`jam_mulai`: "08:00"<br>`jam_selesai`: "10:00"<br>`tujuan`: "Rapat"<br>`urgensi_score`: 2<br>`is_student_borrower`: false | Peminjaman berhasil dibuat dan status otomatis `approved` (karena tidak ada jadwal bentrok). |
| APM-03 | Admin mengajukan peminjaman untuk siswa (Dengan Guarantor) | `is_student_borrower`: true<br>`nama_siswa`: "Ahmad"<br>`guarantor_id`: 3 (Guru Rizal) + *Param Waktu Valid* | Peminjaman berhasil dibuat. Data nama siswa dan guru penanggung jawab tersimpan. |
| APM-03b | Guarantor bukan berperan Guru | `is_student_borrower`: true<br>`guarantor_id`: ID akun Staf/Admin | Gagal diajukan. Validasi: "Guru penanggung jawab harus akun dengan peran Guru." |
| APM-04 | Pengajuan siswa pada aset *Restricted* | `asset_id`: (ID Aset restricted)<br>`is_student_borrower`: true | Gagal diajukan. Sistem menampilkan validasi: "Aset [Nama] tidak dapat dipinjam oleh siswa." |
| APM-05 | Pengajuan pada aset berstatus selain 'Tersedia' | `asset_id`: (ID Aset rusak) | Gagal diajukan. Sistem menampilkan validasi: "Aset sedang tidak tersedia." |
| APM-06 | Kepsek mengajukan peminjaman pada jadwal yang sudah terisi (Hak Veto) | `asset_id`: 2<br>*Jam konflik dengan peminjaman lain*<br>`is_student_borrower`: false | Peminjaman Kepsek langsung `approved`. Tiket lain yang beririsan berubah menjadi `rejected` dengan alasan "Otomatis ditolak: Hak Veto Admin / Kepala Sekolah.", dan pemiliknya menerima notifikasi. |
| APM-07 | Admin mengajukan peminjaman siswa yang bentrok jadwal (Triggers Algoritma SAW) | `asset_id`: 2<br>`is_student_borrower`: true<br>*Jam konflik dengan peminjaman lain* | Keputusan langsung keluar (tidak tertahan `pending`). Bila menang SAW: `approved`, pesan info "Terdeteksi N konflik jadwal ... disetujui karena menang prioritas (SAW)", tiket yang kalah `rejected` dan pemiliknya dinotifikasi. Bila kalah: `rejected` dengan skor SAW dan alasan, tiket lain tidak berubah. |
| APM-08 | Force Cancel peminjaman yang sudah disetujui | *Pilih peminjaman approved*<br>`cancel_reason`: "Aset perlu diperbaiki mendadak" | Status peminjaman berubah menjadi `canceled`, alasan tersimpan dengan awalan "Dibatalkan oleh [nama]:", dan pemilik tiket menerima notifikasi. |
| APM-09 | Membatalkan tiket yang sudah `rejected`/`canceled` | *Kirim form batal untuk tiket rejected* | Ditolak dengan pesan "Status peminjaman saat ini tidak dapat dibatalkan."; alasan lama tidak tertimpa. |
| APM-10 | Ekspor laporan | `dari`: "2026-05-01"<br>`sampai`: "2026-05-31" lalu klik **Ekspor CSV** | File CSV terunduh berisi tiket dengan tanggal pakai di rentang tersebut saja. |

## 4. Modul Manajemen Peminjaman (Guru & Staf)
**Role User:** Guru, Staf

| ID | Skenario Pengujian | Parameter Input | Hasil yang Diharapkan |
|---|---|---|---|
| GPM-01 | Mengajukan peminjaman normal (Tersedia) | `asset_id`: 3<br>`tgl_pakai`: Hari ini+1<br>`jam_mulai`: "13:00"<br>`jam_selesai`: "15:00"<br>`tujuan`: "Ekstrakurikuler"<br>`urgensi_score`: 1 | Peminjaman berhasil diajukan, status otomatis menjadi `approved` karena jadwal kosong. |
| GPM-02 | Mengajukan peminjaman dengan parameter jam tidak logis | `jam_mulai`: "15:00"<br>`jam_selesai`: "13:00" | Gagal diajukan. Validasi form menolak dengan pesan: "Jam selesai harus setelah jam mulai." |
| GPM-03 | Mengajukan peminjaman di masa lalu | `tgl_pakai`: "2020-01-01" | Gagal diajukan. Validasi error: "Tanggal pakai tidak boleh di masa lalu." |
| GPM-04 | Guru mengajukan peminjaman yang bentrok jadwal (Konflik) | `asset_id`: 3<br>*Jam tumpang tindih dengan peminjaman GPM-01*<br>`urgensi_score`: 4 (Ujian) | Keputusan langsung keluar. SAW membandingkan tiket baru dengan tiket yang beririsan berdasarkan jabatan, urgensi, dan *lead time* (makin awal diajukan makin tinggi). Menang → `approved` dan tiket GPM-01 `rejected` + notifikasi ke pemiliknya; kalah → tiket baru `rejected` dengan skor. |
| GPM-04b | Konflik dengan dua tiket yang tidak saling bentrok | Tiket A 08:00–10:00 dan C 10:30–12:00 sudah `approved`; ajukan B 09:00–11:00 dengan prioritas lebih rendah | Hanya B yang `rejected`; A dan C tetap `approved`. |
| GPM-05 | Uji Keamanan: Akses detail peminjaman milik orang lain | Akses langsung ke URL: `/peminjamans/5` (bukan miliknya) | Sistem memblokir akses dan mengembalikan pesan error 403 (Unauthorized). |
| GPM-06 | Mengajukan untuk hari ini dengan jam yang sudah lewat | `tgl_pakai`: hari ini<br>`jam_mulai`: 1 jam sebelum sekarang | Gagal diajukan. Validasi: "Jam mulai sudah lewat untuk hari ini." |

## 5. Modul Manajemen Pengguna & Pengaturan
**Role User:** Admin (Kepsek, Guru, Staf hanya untuk Ganti Password & Notifikasi)

| ID | Skenario Pengujian | Parameter Input | Hasil yang Diharapkan |
|---|---|---|---|
| USR-01 | Admin menambah pengguna | `name`, `email` unik, `role`: "staf", `password` + konfirmasi (min 8) | Akun tersimpan dengan skor jabatan otomatis 2. |
| USR-02 | Admin menonaktifkan pengguna | *Klik Nonaktifkan pada akun Guru* | Akun hilang dari daftar dan tidak bisa login; riwayat tiketnya tetap ada. |
| USR-03 | Admin menonaktifkan akun sendiri | *Kirim DELETE untuk akun sendiri* | Ditolak: "Anda tidak dapat menghapus akun Anda sendiri." |
| USR-04 | Kepsek membuka menu Pengguna / Pengaturan SAW | Akses `/admin/users` atau `/admin/pengaturan/saw` | 403 (khusus Admin). |
| SAW-01 | Simpan bobot yang totalnya bukan 1 | `C1`: 0.5, `C2`: 0.5, `C3`: 0.5 | Ditolak: "Total bobot harus tepat 1,00". |
| SAW-02 | Simpan bobot valid | `C1`: 0.5, `C2`: 0.3, `C3`: 0.2 | Tersimpan dan dipakai untuk pengajuan berikutnya. |
| SAW-03 | Kembalikan bobot default | *Klik Kembalikan ke Default* | Bobot kembali 0,40 / 0,35 / 0,25. |
| PRF-01 | Ganti password dengan password lama salah | `current_password` salah | Validasi: "Password saat ini salah." |
| PRF-02 | Ganti password valid | password lama benar, password baru + konfirmasi | Password berubah; login berikutnya memakai password baru. |
| NTF-01 | Melihat notifikasi | Tiket pengguna tergeser SAW/Veto atau dibatalkan Admin | Menu Notifikasi menampilkan badge jumlah belum dibaca; klik notifikasi membuka tiket dan menandainya sudah dibaca. |
