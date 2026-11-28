import re

from .base import BasePage


class BookingFormPage(BasePage):
    """Form pengajuan tiket untuk Guru/Staf (/peminjamans/create) atau Admin (/admin/peminjamans/create)."""

    def __init__(self, page, base_url: str, admin: bool = False):
        super().__init__(page, base_url)
        self.form_path = '/admin/peminjamans/create' if admin else '/peminjamans/create'

    def open_form(self):
        return self.open(self.form_path)

    def asset_options(self) -> list[str]:
        return self.page.eval_on_selector('select[name=asset_id]', 's => [...s.options].slice(1).map(o => o.text.trim())')

    def guarantor_options(self) -> list[str]:
        return self.page.eval_on_selector('#guarantor_id', 's => [...s.options].slice(1).map(o => o.text.trim())')

    def submit(self, asset: int, date: str, start: str, end: str, urgency: int, purpose: str = 'Pengujian',
               student: tuple[str, int] | None = None, bypass_html_validation: bool = False) -> int | None:
        """Isi dan kirim form; kembalikan ID tiket bila tersimpan, None bila ditolak validasi."""
        self.open_form()
        if bypass_html_validation:
            self.disable_html_validation()
        self.page.select_option('select[name=asset_id]', str(asset))
        self.page.fill('input[name=tgl_pakai]', date)
        self.page.fill('input[name=jam_mulai]', start)
        self.page.fill('input[name=jam_selesai]', end)
        self.page.fill('textarea[name=tujuan]', purpose)
        self.page.select_option('select[name=urgensi_score]', str(urgency))
        if student:
            self.page.check('#is_student_borrower')
            self.page.fill('#nama_siswa', student[0])
            self.page.select_option('#guarantor_id', str(student[1]))
        self.submit_main_form()
        m = re.search(r'/peminjamans/(\d+)$', self.page.url)
        return int(m.group(1)) if m else None


class TicketPage(BasePage):
    """Detail tiket; status dibaca dari badge."""

    def open_ticket(self, ticket_id: int, admin: bool = False):
        self.open(f'/admin/peminjamans/{ticket_id}' if admin else f'/peminjamans/{ticket_id}')
        return self

    def status(self, ticket_id: int, admin: bool = True) -> str:
        return self.open_ticket(ticket_id, admin).badge()

    def cancel_as_owner(self, reason: str):
        self.page.click('text=Batalkan Peminjaman')
        self.page.fill('#cancel_reason', reason)
        self.click_and_wait('text=Konfirmasi Batal')

    def cancel_as_admin(self, reason: str):
        self.page.fill('#cancel_reason', reason)
        self.click_and_wait('text=Batalkan Tiket')

    def has_admin_cancel_form(self) -> bool:
        return self.page.locator('text=Batalkan Tiket').count() > 0
