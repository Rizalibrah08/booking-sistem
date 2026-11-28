"""Halaman dasar: navigasi dan pembacaan elemen umum (flash, error validasi, badge status)."""


class BasePage:
    FLASH = 'div.flex.items-center.gap-2.animate-fade-in-up'
    FIELD_ERRORS = '.text-rose-500, .text-red-500'
    BADGE = '[class^="badge-"]'
    LOGOUT_BUTTON = 'form[action$="/logout"] button'

    def __init__(self, page, base_url: str):
        self.page = page
        self.base = base_url.rstrip('/')

    def open(self, path: str):
        response = self.page.goto(self.base + path, wait_until='load')
        self.settle()
        return response

    def settle(self, timeout_ms: int = 10000):
        """Tunggu jaringan tenang, tetapi jangan gagal bila aset pihak ketiga (CDN kalender) lambat.

        Sebelumnya tunggu 'networkidle' tanpa batas menyebabkan flaky test di Firefox
        (dashboard memuat FullCalendar dari CDN); halaman sudah lengkap saat event 'load'.
        """
        try:
            self.page.wait_for_load_state('networkidle', timeout=timeout_ms)
        except Exception:
            pass

    @property
    def path(self) -> str:
        return self.page.url.replace(self.base, '')

    def flash(self) -> str:
        loc = self.page.locator(self.FLASH)
        return loc.first.inner_text().strip() if loc.count() else ''

    def errors(self) -> list[str]:
        return [t.strip() for t in self.page.locator(self.FIELD_ERRORS).all_inner_texts() if t.strip()]

    def badge(self) -> str:
        loc = self.page.locator(self.BADGE)
        return loc.first.inner_text().strip().lower() if loc.count() else '?'

    def disable_html_validation(self):
        """Matikan validasi HTML (required/min) agar validasi sisi server ikut teruji."""
        self.page.evaluate("""() => { document.querySelectorAll('form').forEach(f => f.noValidate = true);
            document.querySelectorAll('[required],[min]').forEach(e => { e.removeAttribute('required'); e.removeAttribute('min'); }); }""")

    def click_and_wait(self, target):
        """Klik yang memicu navigasi lalu tunggu halaman BARU selesai dimuat.

        Menunggu load_state saja tidak cukup: di WebKit load_state halaman lama langsung
        terpenuhi sebelum POST dimulai, sehingga perintah berikutnya membatalkan navigasi
        (sesi login tidak terbentuk). `target` boleh selektor string atau Locator.
        """
        with self.page.expect_navigation(wait_until='load'):
            if isinstance(target, str):
                self.page.click(target)
            else:
                target.click()
        self.settle()

    def submit_main_form(self):
        self.click_and_wait('main form button[type=submit]')

    def logout(self):
        self.click_and_wait(self.LOGOUT_BUTTON)

    def unread_badge(self) -> str | None:
        texts = self.page.locator('a[href$="/notifikasi"] span').all_inner_texts()
        return texts[0] if texts else None
