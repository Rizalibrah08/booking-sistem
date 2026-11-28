# language: id
# ID: BDD-03 | Metode: State transition + BDD | Kebutuhan: FR-74, FR-76, NFR-SEC
# Diotomatisasi oleh: tests/Feature/AuditAndPrivacyTest.php
Fitur: Jejak audit dan penghapusan data pribadi
  Agar setiap tindakan penting dapat ditelusuri dan hak subjek data menurut UU PDP terpenuhi

  Skenario: Login gagal tercatat tanpa menyimpan password
    Ketika seseorang login sebagai "guru@test.local" dengan password salah
    Maka jejak audit mencatat "Login gagal" untuk akun tersebut
    Dan password yang dicoba tidak tersimpan di jejak audit

  Skenario: Admin menghapus data pribadi pengguna
    Diberikan Guru memiliki satu tiket peminjaman
    Ketika Admin memilih "Hapus Data Pribadi" untuk Guru tersebut
    Maka nama Guru menjadi "Pengguna Terhapus #<id>" dan email menjadi alamat anonim
    Dan akun tidak bisa login lagi
    Dan tiket tetap tersimpan atas nama anonim
    Dan jejak audit mencatat "Data pribadi pengguna dihapus"
