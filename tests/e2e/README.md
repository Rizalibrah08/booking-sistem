# Black-box E2E (Playwright + Page Object Model)

45 butir uji TC-01 s.d. TC-14 yang dijalankan di browser sungguhan. Rancangan butir uji dan hasilnya ada di `docs/Laporan_Pengujian_MBS_Booking.docx`.

## Struktur

```
tests/e2e/
├── blackbox.py          # runner: logika uji per butir (TC-xx-yy)
├── pages/               # Page Object Model: selektor & aksi per halaman
│   ├── base.py          #   BasePage: open/settle, flash, error validasi, badge status
│   ├── login.py         #   LoginPage
│   ├── booking.py       #   BookingFormPage, TicketPage
│   └── admin.py         #   AssetsPage, UsersPage, SawSettingsPage, NotificationsPage, ProfilePage
├── data/                # data-driven: accounts.csv, login_cases.csv
└── output/<browser>/    # hasil (diabaikan git): results.json + tangkapan layar per butir
```

## Menjalankan

> **Peringatan:** skrip mengubah data (membuat tiket, menonaktifkan akun Rian, mengganti password Arief) dan langkah persiapan memakai `migrate:fresh` yang **menghapus seluruh isi basis data**. Pastikan `.env` menunjuk ke basis data khusus pengujian.

```bash
pip install playwright
python -m playwright install chromium firefox webkit

php artisan migrate:fresh --seed && php artisan cache:clear
php artisan serve --port=8123

# terminal lain
python tests/e2e/blackbox.py                          # Chromium, suite lengkap
BROWSER=firefox python tests/e2e/blackbox.py          # Firefox
BROWSER=webkit SUITE=smoke python tests/e2e/blackbox.py   # WebKit, 6 butir alur kritis
```

Ulangi `migrate:fresh --seed` sebelum menjalankan browser berikutnya karena butir uji saling bergantung pada data (misalnya notifikasi TC-07 berasal dari tiket tergeser pada TC-04).

| Variabel | Default | Arti |
|---|---|---|
| `BASE_URL` | `http://127.0.0.1:8123` | Alamat aplikasi |
| `BROWSER` | `chromium` | `chromium`, `firefox`, atau `webkit` |
| `SUITE` | `full` | `full` (45 butir) atau `smoke` (TC-01-01, TC-01-02, TC-03-01, TC-04-01, TC-05-01, TC-14-01) |
| `HEADLESS` | `1` | `0` untuk melihat browser |

Exit code 0 bila semua butir lulus, 1 bila ada yang gagal (dipakai CI).

## Menambah butir uji

1. Tambah aksi/selektor halaman baru di `pages/` (jangan menulis selektor di `blackbox.py`).
2. Tambah fungsi uji di `blackbox.py` dan panggil `run('TC-xx-yy', page, fungsi)`; fungsi mengembalikan `(lulus, hasil_aktual)`.
3. Untuk variasi data, tambah baris di `data/*.csv`.
