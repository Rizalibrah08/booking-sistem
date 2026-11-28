# Uji Keamanan (NFR-SEC-01) — OWASP ZAP

**Hanya jalankan terhadap instance uji lokal milik sendiri** (mis. `http://127.0.0.1:8124` dengan database
uji `mbs_booking_perf`, lihat `tests/performance/README.md`). Active scan mengirim payload serangan dan
mengirim form, sehingga membuat data sampah di database.

| File | Fungsi |
|------|--------|
| `zap-plan-unauth.yaml` | Plan Automation Framework A: spider + pasif + active scan tanpa login (halaman login, aset publik) |
| `zap-plan-auth.yaml` | Plan B: spider + pasif + active scan dengan sesi guru (dashboard, peminjaman, notifikasi) |
| `login-cookie.sh` | Login dengan curl (ambil `_token`, POST /login) dan cetak header `Cookie` sesi |

Hasil: `docs/hasil-uji/nonfungsional/zap/` (HTML + JSON) dan analisis di
`docs/hasil-uji/nonfungsional/LAPORAN_UJI_NONFUNGSIONAL.md`.

## Menjalankan (ZAP 2.17 Crossplatform + JDK 17+)

```bash
ZAP_HOME=/path/ke/ZAP_2.17.0          # hasil ekstrak zip Crossplatform
ZAPDIR=/path/ke/zap-home-sementara    # direktori konfigurasi ZAP terpisah
export ZAP_TARGET=http://127.0.0.1:8124
export ZAP_REPORT_DIR="$(pwd)/docs/hasil-uji/nonfungsional/zap"

# Mode -cmd tetap membuka proxy lokal (default 127.0.0.1:8080) dan server callback.
# Port 0 = port acak dari OS sehingga tidak bentrok dengan layanan lain.
ZAP_OPTS=(-cmd -dir "$ZAPDIR" -silent
  -config network.localServers.mainProxy.address=127.0.0.1 -config network.localServers.mainProxy.port=0
  -config callback.localaddr=127.0.0.1 -config callback.port=0)

# A. tanpa login
java -Xmx1536m -jar "$ZAP_HOME/zap-2.17.0.jar" "${ZAP_OPTS[@]}" -autorun tests/security/zap-plan-unauth.yaml

# B. dengan sesi guru: cookie disuntikkan oleh aturan Replacer (header Cookie)
COOKIE="$(bash tests/security/login-cookie.sh "$ZAP_TARGET" rizal@mbs.sch.id password)"
java -Xmx1536m -jar "$ZAP_HOME/zap-2.17.0.jar" "${ZAP_OPTS[@]}" \
  -config "replacer.full_list(0).description=sesi-guru" -config "replacer.full_list(0).enabled=true" \
  -config "replacer.full_list(0).matchtype=REQ_HEADER" -config "replacer.full_list(0).matchstr=Cookie" \
  -config "replacer.full_list(0).regex=false" -config "replacer.full_list(0).replacement=$COOKIE" \
  -autorun tests/security/zap-plan-auth.yaml
```

Plan B memeriksa `GET /dashboard` = 200 sebelum dan sesudah scan; bila hasilnya 302 berarti sesi tidak
terpakai/terputus dan hasil scan tidak mewakili area ber-login.
