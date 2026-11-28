# language: id
# ID: BDD-02 | Metode: Decision table + BDD | Kebutuhan: FR-43, FR-44
# Diotomatisasi oleh: tests/Feature/BookingFlowTest.php, tests/Feature/ConflictResolutionTest.php, tests/e2e/blackbox.py (TC-05-01, TC-05-02)
Fitur: Hak Veto Kepala Sekolah dan Admin
  Agar agenda pimpinan selalu mendapat fasilitas

  Skenario: Kepala Sekolah mengambil slot yang sudah dipakai Guru
    Diberikan Guru memiliki tiket approved Lab IPA H+9 08.00-10.00 urgensi "Ujian"
    Ketika Kepala Sekolah mengajukan Lab IPA H+9 09.00-10.00 bukan atas nama siswa
    Maka tiket Kepala Sekolah langsung "approved" tanpa perhitungan SAW
    Dan tiket Guru menjadi "rejected" dengan alasan "Hak Veto"
    Dan Guru menerima notifikasi

  Skenario: Guru mengajukan slot milik Kepala Sekolah
    Diberikan Kepala Sekolah memiliki tiket approved Lab IPA H+9 09.00-10.00
    Ketika Guru mengajukan Lab IPA H+9 09.30-11.00 urgensi "Ujian"
    Maka tiket Guru "rejected" dengan pesan "Hak Veto"
    Dan tiket Kepala Sekolah tetap "approved"
