# language: id
# ID: BDD-01 | Metode: Decision table + BDD | Kebutuhan: FR-45..FR-51
# Diotomatisasi oleh: tests/Feature/ConflictResolutionTest.php, tests/e2e/blackbox.py (TC-04-01..04)
Fitur: Penyelesaian konflik jadwal dengan SAW
  Sebagai pengguna sekolah
  Saya ingin bentrok jadwal diputuskan secara objektif
  Agar fasilitas dipakai oleh kegiatan yang paling prioritas

  Latar:
    Diberikan aset "Aula Utama" berstatus tersedia
    Dan bobot SAW default C1 0,40, C2 0,35, C3 0,25

  Skenario: Tiket baru berprioritas lebih tinggi menggeser tiket lama
    Diberikan Staf memiliki tiket approved Aula Utama H+6 08.00-10.00 dengan urgensi "Ekskul"
    Ketika Guru mengajukan Aula Utama H+6 09.00-11.00 dengan urgensi "Ujian"
    Maka tiket Guru berstatus "approved" dengan skor SAW 1,0000
    Dan tiket Staf berstatus "rejected" dengan alasan "Ditolak oleh SAW"
    Dan Staf menerima notifikasi bahwa tiketnya tergeser

  Skenario: Tiket baru yang kalah hanya menolak dirinya sendiri
    Diberikan tiket A 08.00-10.00 dan tiket C 10.30-12.00 approved dengan urgensi "Ujian"
    Ketika Staf mengajukan tiket B 09.00-11.00 dengan urgensi "Ekskul"
    Maka tiket B berstatus "rejected"
    Dan tiket A dan tiket C tetap "approved"

  Skenario: Skor seri dimenangkan pengaju pertama
    Diberikan Guru Arief memiliki tiket approved Lab IPA H+8 13.00-15.00 urgensi "KBM"
    Ketika Guru Siti mengajukan slot yang sama dengan urgensi "KBM"
    Maka tiket Siti berstatus "rejected"
    Dan tiket Arief tetap "approved"

  Kerangka Skenario: Pengaju yang lebih awal mendapat nilai lead time lebih tinggi
    Diberikan tanggal pengajuan 10 Mei 2026
    Ketika tanggal pakai <selisih> hari setelahnya
    Maka skor lead time adalah <skor>

    Contoh:
      | selisih | skor |
      | 2       | 1    |
      | 3       | 2    |
      | 6       | 2    |
      | 7       | 3    |
