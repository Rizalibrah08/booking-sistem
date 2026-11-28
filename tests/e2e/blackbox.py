"""Black-box test MBS Booking di browser (Playwright + Page Object Model).

45 butir uji TC-01 s.d. TC-14. Selektor halaman ada di tests/e2e/pages/, data uji di tests/e2e/data/.

Prasyarat (lihat tests/e2e/README.md):
  pip install playwright && python -m playwright install chromium firefox webkit
  php artisan migrate:fresh --seed && php artisan cache:clear
  php artisan serve --port=8123

Variabel lingkungan:
  BASE_URL  alamat aplikasi (default http://127.0.0.1:8123)
  BROWSER   chromium | firefox | webkit (default chromium)
  SUITE     full | smoke (default full; smoke = 6 butir alur kritis untuk regresi cepat)
  HEADLESS  1 | 0 (default 1)

Hasil: tests/e2e/output/<browser>/results.json + tangkapan layar per butir uji.

PERINGATAN: skrip mengubah data (membuat tiket, menonaktifkan akun, mengganti password).
Jalankan hanya pada basis data pengujian, dan reset basis data sebelum setiap browser.
"""
import csv
import datetime as dt
import json
import os
import sys

from playwright.sync_api import sync_playwright

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from pages import (AssetsPage, BasePage, BookingFormPage, LoginPage, NotificationsPage,  # noqa: E402
                   ProfilePage, SawSettingsPage, TicketPage, UsersPage)

sys.stdout.reconfigure(encoding='utf-8')
BASE = os.environ.get('BASE_URL', 'http://127.0.0.1:8123').rstrip('/')
BROWSER = os.environ.get('BROWSER', 'chromium')
SUITE = os.environ.get('SUITE', 'full')
HEADLESS = os.environ.get('HEADLESS', '1') != '0'
SMOKE = {'TC-01-01', 'TC-01-02', 'TC-03-01', 'TC-04-01', 'TC-05-01', 'TC-14-01'}

ROOT = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(ROOT, 'output', BROWSER)
EV = os.path.join(OUT, 'evidence')
os.makedirs(EV, exist_ok=True)

TODAY = dt.date.today()
D = lambda n: (TODAY + dt.timedelta(days=n)).isoformat()  # noqa: E731
PW = 'password'  # password akun demo hasil seeder (bukan data produksi)
ASSET = {'aula': 1, 'labkom': 2, 'rapat': 3, 'labipa': 4, 'futsal': 5}


def read_csv(name):
    with open(os.path.join(ROOT, 'data', name), encoding='utf-8') as f:
        return list(csv.DictReader(f))


EMAIL = {row['alias']: row['email'] for row in read_csv('accounts.csv')}
LOGIN_CASES = {row['id']: row for row in read_csv('login_cases.csv')}
results = []


def record(cid, ok, actual, page, full_page=False):
    path = os.path.join(EV, f'{cid}.png')
    try:
        page.screenshot(path=path, full_page=full_page)
    except Exception:
        path = None
    results.append({'id': cid, 'status': 'Pass' if ok else 'Fail', 'actual': actual, 'shot': path, 'browser': BROWSER})
    print(('PASS' if ok else 'FAIL'), cid, '|', actual)


def run(cid, page, fn):
    if SUITE == 'smoke' and cid not in SMOKE:
        return
    try:
        ok, actual = fn()
    except Exception as e:  # kegagalan eksekusi dicatat sebagai Fail beserta pesannya
        ok, actual = False, f'Error saat eksekusi: {str(e).splitlines()[0][:160]}'
    record(cid, ok, actual, page)


with sync_playwright() as p:
    browser = getattr(p, BROWSER).launch(headless=HEADLESS)
    ctx = browser.new_context(viewport={'width': 1280, 'height': 800}, locale='id-ID')
    page = ctx.new_page()
    page.on('dialog', lambda d: d.accept())

    # Konteks Admin terpisah hanya untuk memeriksa status tiket pihak lain.
    actx = browser.new_context(viewport={'width': 1280, 'height': 800})
    ap = actx.new_page()
    LoginPage(ap, BASE).login(EMAIL['admin'], PW)

    login = LoginPage(page, BASE)
    base = BasePage(page, BASE)
    form = BookingFormPage(page, BASE)
    admin_form = BookingFormPage(page, BASE, admin=True)
    ticket = TicketPage(page, BASE)
    checker = TicketPage(ap, BASE)
    T = {}

    def as_user(alias, password=PW):
        return login.login(EMAIL.get(alias, alias), password)

    # ── TC-01 Login (data-driven dari data/login_cases.csv) ────────────────────
    def login_case(cid):
        c = LOGIN_CASES[cid]

        def fn():
            as_user(c['akun'], c['password'])
            path = base.path
            msg = '; '.join(base.errors())
            ok = path.endswith(c['harapan_url']) and (not c['harapan_url'] == '/dashboard' or '/admin' not in path)
            if c['harapan_pesan']:
                ok = ok and c['harapan_pesan'] in msg
                return ok, f'Tetap di halaman login, pesan: "{msg}"'
            return ok, f'Masuk ke {path}'
        return fn

    run('TC-01-01', page, login_case('TC-01-01'))
    run('TC-01-02', page, login_case('TC-01-02'))

    def tc0103():
        msg = login.submit_empty()
        return '/login' in base.path and bool(msg), f'Form tidak terkirim; browser menampilkan "{msg}"'
    run('TC-01-03', page, tc0103)
    run('TC-01-04', page, login_case('TC-01-04'))

    def tc0105():
        msgs = []
        for _ in range(6):
            as_user('siti', 'salah123')
            msgs.append('; '.join(base.errors()))
        ok = 'Email atau password salah' in msgs[4] and 'Terlalu banyak percobaan' in msgs[5]
        return ok, f'Percobaan ke-5: "{msgs[4]}"; percobaan ke-6: "{msgs[5]}"'
    run('TC-01-05', page, tc0105)

    # ── TC-02 Otorisasi ───────────────────────────────────────────────────────
    def tc0201():
        as_user('rizal')
        r = base.open('/admin/dashboard')
        return r.status == 403, f'HTTP {r.status} saat Guru membuka /admin/dashboard'
    run('TC-02-01', page, tc0201)

    def tc0202():
        page.context.clear_cookies()
        base.open('/dashboard')
        return base.path.endswith('/login'), f'Diarahkan ke {base.path}'
    run('TC-02-02', page, tc0202)

    def tc0203():
        as_user('kepsek')
        r = base.open('/admin/users')
        return r.status == 403, f'HTTP {r.status} saat Kepsek membuka /admin/users'
    run('TC-02-03', page, tc0203)

    # ── TC-03 Pengajuan & validasi ────────────────────────────────────────────
    def tc0301():
        as_user('rizal')
        tid = form.submit(ASSET['labkom'], D(3), '08:00', '10:00', 3, 'KBM Informatika')
        T['rizal_labkom'] = tid
        return tid is not None and base.badge() == 'approved', f'Tiket #{tid} dibuat, status {base.badge()}; pesan: "{base.flash()}"'
    run('TC-03-01', page, tc0301)

    def rejected_by_validation(start, end, date, needle, label):
        def fn():
            as_user('rizal')
            tid = form.submit(ASSET['labkom'], date, start, end, 3, bypass_html_validation=True)
            e = base.errors()
            return tid is None and any(needle in x for x in e), f'{label}, pesan: "{"; ".join(e)}"'
        return fn

    run('TC-03-02', page, rejected_by_validation('15:00', '13:00', D(4), 'Jam selesai harus setelah jam mulai', 'Ditolak'))
    run('TC-03-03', page, rejected_by_validation('08:00', '09:00', D(-1), 'masa lalu', 'Ditolak'))

    now = dt.datetime.now()
    past_start, past_end = (now - dt.timedelta(hours=1)).strftime('%H:%M'), (now - dt.timedelta(minutes=30)).strftime('%H:%M')
    run('TC-03-04', page, rejected_by_validation(past_start, past_end, D(0), 'sudah lewat', f'Jam mulai {past_start} hari ini ditolak'))

    def tc0305():
        as_user('rizal')
        form.open_form()
        opts = form.asset_options()
        return not any('Kamera' in o for o in opts), f'Pilihan aset: {len(opts)} aset tersedia; "Kamera DSLR Canon" (maintenance) tidak tampil'
    run('TC-03-05', page, tc0305)

    def tc0306():
        as_user('admin')
        tid = admin_form.submit(ASSET['rapat'], D(5), '08:00', '09:00', 2, student=('Ahmad', 3))
        e = base.errors()
        return tid is None and any('tidak dapat dipinjam oleh siswa' in x for x in e), f'Ditolak, pesan: "{"; ".join(e)}"'
    run('TC-03-06', page, tc0306)

    def tc0307():
        as_user('admin')
        admin_form.open_form()
        opts = admin_form.guarantor_options()
        tid = admin_form.submit(ASSET['aula'], D(5), '08:00', '09:00', 1, 'Latihan pidato', student=('Ahmad', 3))
        T['siswa'] = tid
        ok = set(opts) == {'Muhammad Rizal Ibrahim', 'Siti Rahayu', 'Arief Mahmudi'} and base.badge() == 'approved'
        return ok, f'Pilihan penanggung jawab hanya Guru ({", ".join(opts)}); tiket siswa #{tid} {base.badge()}'
    run('TC-03-07', page, tc0307)

    # ── TC-04 Konflik & SAW ───────────────────────────────────────────────────
    def tc0401():
        as_user('dewi')
        T['dewi_aula'] = form.submit(ASSET['aula'], D(6), '08:00', '10:00', 1, 'Latihan paduan suara')
        as_user('rizal')
        tid = form.submit(ASSET['aula'], D(6), '09:00', '11:00', 4, 'Ujian praktik')
        T['rizal_aula'] = tid
        s_new, f = base.badge(), base.flash()
        s_old = checker.status(T['dewi_aula'])
        return s_new == 'approved' and s_old == 'rejected', f'Tiket Guru #{tid} {s_new} ("{f}"); tiket Staf #{T["dewi_aula"]} menjadi {s_old}'
    run('TC-04-01', page, tc0401)

    def tc0402():
        as_user('rian')
        tid = form.submit(ASSET['aula'], D(6), '10:00', '12:00', 1, 'Rapat koperasi')
        s_new, f = base.badge(), base.flash()
        s_old = checker.status(T['rizal_aula'])
        return s_new == 'rejected' and s_old == 'approved', f'Tiket baru #{tid} {s_new} ("{f}"); tiket pemenang #{T["rizal_aula"]} tetap {s_old}'
    run('TC-04-02', page, tc0402)

    def tc0403():
        as_user('rizal')
        a = form.submit(ASSET['futsal'], D(7), '08:00', '10:00', 4, 'Ujian olahraga')
        as_user('arief')
        c = form.submit(ASSET['futsal'], D(7), '10:30', '12:00', 4, 'Ujian olahraga')
        T['arief_futsal'] = c
        as_user('dewi')
        b = form.submit(ASSET['futsal'], D(7), '09:00', '11:00', 1, 'Senam staf')
        sb, sa, sc = base.badge(), checker.status(a), checker.status(c)
        return sb == 'rejected' and sa == 'approved' and sc == 'approved', f'B (09.00-11.00) #{b} {sb}; A (08.00-10.00) #{a} {sa}; C (10.30-12.00) #{c} {sc}'
    run('TC-04-03', page, tc0403)

    def tc0404():
        as_user('arief')
        a = form.submit(ASSET['labipa'], D(8), '13:00', '15:00', 3, 'Praktikum')
        as_user('siti')
        b = form.submit(ASSET['labipa'], D(8), '13:00', '15:00', 3, 'Praktikum')
        sb, f, sa = base.badge(), base.flash(), checker.status(a)
        return sb == 'rejected' and sa == 'approved', f'Skor sama: tiket pertama #{a} {sa}, tiket kedua #{b} {sb} ("{f}")'
    run('TC-04-04', page, tc0404)

    # ── TC-05 Hak Veto ────────────────────────────────────────────────────────
    def tc0501():
        as_user('rizal')
        g = form.submit(ASSET['labipa'], D(9), '08:00', '10:00', 4, 'Ujian IPA')
        as_user('kepsek')
        k = admin_form.submit(ASSET['labipa'], D(9), '09:00', '10:00', 2, 'Rapat pimpinan')
        T['kepsek'] = k
        sk, f, sg = base.badge(), base.flash(), checker.status(g)
        return sk == 'approved' and sg == 'rejected', f'Tiket Kepsek #{k} {sk} ("{f}"); tiket Guru #{g} menjadi {sg}'
    run('TC-05-01', page, tc0501)

    def tc0502():
        as_user('siti')
        t = form.submit(ASSET['labipa'], D(9), '09:30', '11:00', 4, 'Ujian')
        st, f, sk = base.badge(), base.flash(), checker.status(T['kepsek'])
        return st == 'rejected' and 'Hak Veto' in f and sk == 'approved', f'Tiket Guru #{t} {st} ("{f}"); tiket Kepsek tetap {sk}'
    run('TC-05-02', page, tc0502)

    # ── TC-06 Pembatalan ──────────────────────────────────────────────────────
    def tc0601():
        as_user('rizal')
        ticket.open_ticket(T['rizal_labkom'])
        ticket.cancel_as_owner('Jadwal KBM dipindah')
        return base.badge() == 'canceled', f'Status menjadi {base.badge()}; pesan: "{base.flash()}"'
    run('TC-06-01', page, tc0601)

    def tc0602():
        as_user('admin')
        ticket.open_ticket(T['arief_futsal'], admin=True)
        ticket.cancel_as_admin('Lapangan diperbaiki')
        s = checker.status(T['arief_futsal'])
        return s == 'canceled', f'Status tiket #{T["arief_futsal"]} menjadi {s}; pesan: "{base.flash() or "Peminjaman berhasil dibatalkan."}"'
    run('TC-06-02', page, tc0602)

    def tc0603():
        as_user('admin')
        ticket.open_ticket(T['dewi_aula'], admin=True)
        has = ticket.has_admin_cancel_form()
        return not has, f'Tiket rejected #{T["dewi_aula"]}: form/tombol pembatalan {"tampil" if has else "tidak tampil"}'
    run('TC-06-03', page, tc0603)

    # ── TC-07 Notifikasi ──────────────────────────────────────────────────────
    notif = NotificationsPage(page, BASE)

    def tc0701():
        as_user('dewi')
        badge_txt = notif.unread_badge()
        notif.open_list()
        n, first = notif.count(), notif.first_text()
        return n >= 1 and bool(badge_txt), f'Badge menu: {badge_txt or "-"}; {n} notifikasi, teratas: "{first}"'
    run('TC-07-01', page, tc0701)

    def tc0702():
        as_user('dewi')
        notif.open_list()
        url = notif.open_oldest()
        base.open('/dashboard')
        left = base.unread_badge()
        return '/peminjamans/' in url, f'Diarahkan ke {url}; badge belum dibaca kini {left or "hilang (0)"}'
    run('TC-07-02', page, tc0702)

    def tc0703():
        as_user('arief')
        notif.open_list()
        txt = page.locator('main').inner_text()
        ok = 'dibatalkan oleh Administrator' in txt
        return ok, 'Notifikasi pembatalan oleh Administrator ' + ('tampil' if ok else 'tidak ada')
    run('TC-07-03', page, tc0703)

    # ── TC-08 Manajemen aset ──────────────────────────────────────────────────
    assets = AssetsPage(page, BASE)

    def tc0801():
        as_user('admin')
        assets.create('Ruang Multimedia')
        return 'Ruang Multimedia' in page.locator('main').inner_text(), f'Pesan: "{base.flash()}"; aset tampil di daftar'
    run('TC-08-01', page, tc0801)

    def tc0802():
        as_user('admin')
        assets.create('', category='alat', bypass_html_validation=True)
        e = base.errors()
        return any('Nama aset wajib diisi' in x for x in e), f'Ditolak, pesan: "{"; ".join(e)}"'
    run('TC-08-02', page, tc0802)

    def tc0803():
        as_user('admin')
        assets.delete('Aula Utama')
        f = base.flash()
        return 'jadwal aktif' in f and 'Aula Utama' in assets.table_text(), f'Ditolak: "{f}"'
    run('TC-08-03', page, tc0803)

    def tc0804():
        as_user('admin')
        assets.delete('Ruang Multimedia')
        gone = 'Ruang Multimedia' not in assets.table_text()
        return gone and 'berhasil dihapus' in base.flash(), f'Pesan: "{base.flash()}"; aset hilang dari daftar'
    run('TC-08-04', page, tc0804)

    # ── TC-09 Manajemen pengguna ──────────────────────────────────────────────
    users = UsersPage(page, BASE)

    def tc0901():
        as_user('admin')
        users.create('Penguji Baru', 'penguji@mbs.sch.id', 'staf', 'rahasia1')
        row = users.row_text('penguji@mbs.sch.id')
        return 'Staf' in row and '2' in row, f'Pesan: "{base.flash()}"; baris: {" | ".join(row.split())[:80]}'
    run('TC-09-01', page, tc0901)

    def tc0902():
        as_user('admin')
        users.create('Duplikat', EMAIL['dewi'], 'staf', 'rahasia1')
        e = base.errors()
        return any('sudah dipakai' in x for x in e), f'Ditolak, pesan: "{"; ".join(e)}"'
    run('TC-09-02', page, tc0902)

    def tc0903():
        as_user('admin')
        users.create('Pendek', 'pendek@mbs.sch.id', 'guru', 'rahasia')
        e = base.errors()
        return any('minimal 8' in x for x in e), f'Password 7 karakter ditolak, pesan: "{"; ".join(e)}"'
    run('TC-09-03', page, tc0903)

    def tc0904():
        as_user('admin')
        users.deactivate(EMAIL['rian'])
        f = base.flash()
        as_user('rian')
        e = base.errors()
        return '/login' in base.path and any('salah' in x for x in e), f'"{f}"; login Rian kemudian ditolak: "{"; ".join(e)}"'
    run('TC-09-04', page, tc0904)

    def tc0905():
        as_user('admin')
        can = users.can_deactivate(EMAIL['admin'])
        return not can, 'Tombol Nonaktifkan pada akun sendiri ' + ('tampil' if can else 'tidak tampil')
    run('TC-09-05', page, tc0905)

    # ── TC-10 Pengaturan bobot SAW ────────────────────────────────────────────
    saw = SawSettingsPage(page, BASE)

    def tc1001():
        as_user('admin')
        live = saw.fill('0.5', '0.5', '0.5')
        saw.save()
        return 'Total bobot harus tepat 1,00' in base.flash(), f'Total live {live}; ditolak: "{base.flash()}"'
    run('TC-10-01', page, tc1001)

    def tc1002():
        as_user('admin')
        saw.fill('0.5', '0.3', '0.2')
        saw.save()
        vals = saw.values()
        return 'berhasil disimpan' in base.flash() and vals == ['0.5', '0.3', '0.2'], f'"{base.flash()}"; nilai tersimpan {vals}'
    run('TC-10-02', page, tc1002)

    def tc1003():
        as_user('admin')
        saw.reset()
        vals = saw.values()
        return vals == ['0.4', '0.35', '0.25'], f'"{base.flash()}"; nilai kembali {vals}'
    run('TC-10-03', page, tc1003)

    # ── TC-11 Ganti password ──────────────────────────────────────────────────
    profile = ProfilePage(page, BASE)

    def tc1101():
        as_user('arief')
        profile.change_password('salah123', 'passwordbaru1')
        e = base.errors()
        return any('Password saat ini salah' in x for x in e), f'Ditolak, pesan: "{"; ".join(e)}"'
    run('TC-11-01', page, tc1101)

    def tc1102():
        as_user('arief')
        profile.change_password(PW, 'abc1234')
        e = base.errors()
        return any('minimal 8' in x for x in e), f'Password baru 7 karakter ditolak, pesan: "{"; ".join(e)}"'
    run('TC-11-02', page, tc1102)

    def tc1103():
        as_user('arief')
        profile.change_password(PW, 'passwordbaru1')
        f = base.flash()
        as_user('arief', 'passwordbaru1')
        return 'berhasil diganti' in f and base.path.endswith('/dashboard'), f'"{f}"; login ulang dengan password baru berhasil ({base.path})'
    run('TC-11-03', page, tc1103)

    # ── TC-12 Ekspor laporan ──────────────────────────────────────────────────
    def tc1201():
        as_user('rizal')
        far = form.submit(ASSET['labkom'], D(40), '08:00', '09:00', 3, 'Di luar rentang')
        as_user('kepsek')
        base.open(f'/admin/peminjamans?dari={D(1)}&sampai={D(10)}')
        with page.expect_download() as dl:
            page.click('text=Ekspor CSV')
        path = os.path.join(EV, 'laporan.csv')
        dl.value.save_as(path)
        rows = open(path, encoding='utf-8-sig').read().strip().splitlines()
        far_code = f'#TKT-{far:04d}'
        ok = len(rows) > 1 and not any(far_code in r for r in rows)
        return ok, f'File {dl.value.suggested_filename}: {len(rows) - 1} tiket dalam rentang; tiket {far_code} (H+40) tidak ikut'
    run('TC-12-01', page, tc1201)

    # ── TC-13 Tampilan responsif ──────────────────────────────────────────────
    def tc1301():
        m = browser.new_context(viewport={'width': 390, 'height': 844})
        mp = m.new_page()
        LoginPage(mp, BASE).login(EMAIL['admin'], PW)
        mbase = BasePage(mp, BASE)
        bad = []
        for path in ('/admin/dashboard', '/admin/assets', '/admin/peminjamans', '/admin/users', '/admin/pengaturan/saw'):
            mbase.open(path)
            if mp.evaluate('document.documentElement.scrollWidth') > 391:
                bad.append(path)
        mbase.open('/admin/users')
        ok = not bad
        record('TC-13-01', ok, 'Semua 5 halaman admin pas di lebar 390 px' if ok else f'Melebar: {bad}', mp, full_page=True)
        m.close()
    if SUITE != 'smoke':
        try:
            tc1301()
        except Exception as e:
            record('TC-13-01', False, f'Error saat eksekusi: {str(e).splitlines()[0][:160]}', page)

    # ── TC-14 Logout ──────────────────────────────────────────────────────────
    def tc1401():
        as_user('rizal')
        base.logout()
        url = base.path
        base.open('/dashboard')
        return url.endswith('/login') and base.path.endswith('/login'), 'Kembali ke /login; membuka /dashboard setelah logout diarahkan ke /login'
    run('TC-14-01', page, tc1401)

    browser.close()

with open(os.path.join(OUT, 'results.json'), 'w', encoding='utf-8') as f:
    json.dump(results, f, ensure_ascii=False, indent=1)
passed = sum(r['status'] == 'Pass' for r in results)
print(f'TOTAL {len(results)} PASS {passed} BROWSER {BROWSER} SUITE {SUITE}')
sys.exit(0 if passed == len(results) else 1)
