# Uji Non-Fungsional (Kinerja) — MBS Booking

Isi folder ini:

| File | Fungsi |
|------|--------|
| `mbs-load-test.jmx` | Rencana uji Apache JMeter (dihasilkan oleh `build_jmx.py`, jangan diedit manual) |
| `build_jmx.py` | Generator `.jmx` (alur, assertion, profil beban) |
| `users.csv` | Akun demo guru/staf (password seeder: `password`) |
| `seed-perf-data.sql` | 600 data peminjaman sintetis agar dashboard/daftar tidak kosong |
| `httpd-perf.conf.template` | Konfigurasi Apache XAMPP terpisah (port uji, `SetEnv` variabel Laravel, tanpa `.env`) |
| `monitor-resources.ps1` | Sampling CPU/RAM proses httpd, mysqld, java ke CSV |

Hasil uji dan analisis: `docs/hasil-uji/nonfungsional/`.
Uji keamanan (OWASP ZAP): `tests/security/`.

## Alur yang disimulasikan (per iterasi virtual user)

1. `GET /login` → ekstrak `_token` (Regular Expression Extractor)
2. `POST /login` (akun dari `users.csv`, Cookie Manager) → harus `302` ke `/dashboard`
3. `GET /dashboard` → `200`
4. `GET /peminjamans` → `200`
5. `GET /peminjamans/create` → `200`, memuat field `asset_id`
6. `POST /logout` → `302` ke `/login`

Think time acak 1–3 dtk (Uniform Random Timer) sebelum langkah 2, 4, 5, 6. Cookie dibersihkan tiap iterasi
(setiap iterasi = sesi pengguna baru). Satu thread group kecil terpisah (default 1 VU, jeda 20 dtk) mengajukan
booking sungguhan `POST /peminjamans` dengan tanggal 3–62 hari ke depan agar data tidak membengkak.

## Profil beban (properti `-J`)

| Properti | Default | Arti |
|----------|---------|------|
| `host`, `port`, `protocol` | `127.0.0.1`, `8124`, `http` | target |
| `users` | 25 | jumlah VU "browse" (dibagi ke 5 thread group) |
| `rampup` | 60 | detik ramp-up linear |
| `hold` | 120 | detik beban puncak |
| `rampdown` | 60 | detik ramp-down (20% VU berhenti tiap `rampdown/4` dtk) |
| `think_min`, `think_range` | 1000, 2000 | think time = `think_min + acak(0..think_range)` ms |
| `booking_users`, `booking_pacing`, `booking_delay` | 1, 20000, 10 | VU pengaju booking, jeda per pengajuan (ms), tunda mulai (dtk) |
| `users_csv` | `users.csv` | file akun |

## Menyiapkan lingkungan uji (tanpa mengubah proyek / XAMPP)

Contoh di Git Bash. `WORK` = folder kerja di luar proyek, `PROJECT` = root proyek, `XAMPP` = root XAMPP.

```bash
WORK=/path/ke/folder-kerja; PROJECT=$(pwd); XAMPP=/c/xampp
mkdir -p "$WORK"/{logs,lstorage/app/public,lstorage/framework/{cache/data,sessions,views},lstorage/logs}

# 1) MariaDB XAMPP dengan datadir baru, port 3307
"$XAMPP/mysql/bin/mysql_install_db.exe" --datadir="$WORK/mysql-data" --port=3307
"$XAMPP/mysql/bin/mysqld.exe" --defaults-file="$WORK/mysql-data/my.ini" --console &
"$XAMPP/mysql/bin/mysql.exe" -h127.0.0.1 -P3307 -uroot -e "CREATE DATABASE mbs_booking_perf CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

# 2) Migrasi + seeder + data sintetis (variabel lingkungan, bukan .env)
export APP_ENV=local APP_DEBUG=false APP_KEY=base64:... DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3307 \
       DB_DATABASE=mbs_booking_perf DB_USERNAME=root DB_PASSWORD= SESSION_DRIVER=file CACHE_STORE=file \
       LARAVEL_STORAGE_PATH="$WORK/lstorage"
php artisan migrate:fresh --seed --force
"$XAMPP/mysql/bin/mysql.exe" -h127.0.0.1 -P3307 -uroot mbs_booking_perf < tests/performance/seed-perf-data.sql

# 3) Apache XAMPP dengan konfigurasi sendiri (port 8124); isi APP_KEY di template bila perlu
W=$(cygpath -m "$WORK"); P=$(cygpath -m "$PROJECT"); X=$(cygpath -m "$XAMPP")
sed -e "s#@@WORKDIR@@#$W#g" -e "s#@@PROJECT@@#$P#g" -e "s#@@XAMPP@@#$X#g" -e "s#@@PORT@@#8124#g" -e "s#@@DBPORT@@#3307#g" \
    tests/performance/httpd-perf.conf.template > "$WORK/httpd-perf.conf"
"$XAMPP/apache/bin/httpd.exe" -f "$W/httpd-perf.conf" -t && "$XAMPP/apache/bin/httpd.exe" -f "$W/httpd-perf.conf" &
```

`LARAVEL_STORAGE_PATH` membuat sesi, cache view, dan log ditulis ke folder kerja, bukan ke `storage/` proyek.

## Menjalankan JMeter (non-GUI)

Butuh JDK 17+ (diuji dengan Temurin 21) dan Apache JMeter 5.6.3 (zip resmi, cukup diekstrak).

```bash
JMETER_HOME=/path/ke/apache-jmeter-5.6.3
# (opsional) regenerasi .jmx setelah mengubah generator
python tests/performance/build_jmx.py

# NFR-PERF-01 load test: 25 VU, ramp-up 60 s, hold 120 s, ramp-down 60 s
"$JMETER_HOME/bin/jmeter" -n -t tests/performance/mbs-load-test.jmx \
  -Jusers=25 -Jrampup=60 -Jhold=120 -Jrampdown=60 \
  -l out/load25.jtl -j out/load25.log -e -o out/jmeter-load-25vu

# NFR-PERF-02 stress test: ulangi dengan -Jusers=50 lalu -Jusers=100 (-Jrampdown=30),
# lalu pemulihan: -Jusers=10 -Jrampup=10 -Jhold=80 -Jrampdown=0 -Jbooking_users=0
# NFR-PERF-03 soak: -Jusers=20 -Jrampup=30 -Jhold=600 -Jrampdown=0 -Jbooking_pacing=60000
```

Di Windows gunakan `jmeter.bat`, atau langsung `java -jar "$JMETER_HOME/bin/ApacheJMeter.jar" -n ...`
(`jmeter.bat` menunggu tombol bila terjadi error sehingga tidak cocok untuk otomatisasi).

## Observasi resource

```powershell
# PID: httpd anak (pekerja), httpd induk, mysqld, java JMeter
pwsh -File tests/performance/monitor-resources.ps1 -ProcessIds "1234,5678,9012" -OutCsv res.csv -DurationSec 260 -IntervalSec 2
```

CPU per proses dinormalisasi ke semua core (100% = seluruh core penuh). Server dan JMeter berjalan di mesin
yang sama, jadi CPU sistem juga mencakup beban generator dan aplikasi lain yang sedang aktif. Catat baseline
CPU sebelum uji.
