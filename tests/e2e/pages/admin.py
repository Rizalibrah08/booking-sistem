from .base import BasePage


class AssetsPage(BasePage):
    def create(self, name: str, category: str = 'ruangan', status: str = 'tersedia', bypass_html_validation: bool = False):
        self.open('/admin/assets/create')
        if bypass_html_validation:
            self.disable_html_validation()
        if name:
            self.page.fill('#nama_aset', name)
        self.page.select_option('#kategori', category)
        self.page.select_option('#status', status)
        self.submit_main_form()

    def table_text(self) -> str:
        return self.page.locator('main table').inner_text()

    def delete(self, name: str):
        """Klik Hapus pada baris aset (dialog konfirmasi harus disetujui oleh handler page)."""
        self.open('/admin/assets')
        self.click_and_wait(self.page.locator('tr', has_text=name).locator('button', has_text='Hapus'))


class UsersPage(BasePage):
    def create(self, name: str, email: str, role: str, password: str, confirm: str | None = None):
        self.open('/admin/users/create')
        self.disable_html_validation()
        self.page.fill('#name', name)
        self.page.fill('#email', email)
        self.page.select_option('#role', role)
        self.page.fill('#password', password)
        self.page.fill('#password_confirmation', confirm if confirm is not None else password)
        self.submit_main_form()

    def row_text(self, email: str) -> str:
        row = self.page.locator('tr', has_text=email)
        return row.inner_text() if row.count() else ''

    def deactivate(self, email: str):
        self.open('/admin/users')
        self.click_and_wait(self.page.locator('tr', has_text=email).locator('button', has_text='Nonaktifkan'))

    def can_deactivate(self, email: str) -> bool:
        self.open('/admin/users')
        return self.page.locator('tr', has_text=email).locator('button', has_text='Nonaktifkan').count() > 0


class SawSettingsPage(BasePage):
    PATH = '/admin/pengaturan/saw'

    def fill(self, c1: str, c2: str, c3: str) -> str:
        self.open(self.PATH)
        for field, value in (('C1', c1), ('C2', c2), ('C3', c3)):
            self.page.fill(f'#{field}', value)
        return self.page.inner_text('#weight-total')

    def save(self):
        self.click_and_wait('text=Simpan Bobot')

    def reset(self):
        self.open(self.PATH)
        self.click_and_wait('text=Kembalikan ke Default')

    def values(self) -> list[str]:
        return [self.page.input_value(f'#{c}') for c in ('C1', 'C2', 'C3')]


class NotificationsPage(BasePage):
    ITEMS = 'main a[href*="/notifikasi/"]'

    def open_list(self):
        return self.open('/notifikasi')

    def count(self) -> int:
        return self.page.locator(self.ITEMS).count()

    def first_text(self) -> str:
        return self.page.locator(self.ITEMS + ' p').first.inner_text()

    def open_oldest(self) -> str:
        self.click_and_wait(self.page.locator(self.ITEMS).last)
        return self.path


class ProfilePage(BasePage):
    def change_password(self, current: str, new: str, confirm: str | None = None):
        self.open('/profil/password')
        self.disable_html_validation()
        self.page.fill('#current_password', current)
        self.page.fill('#password', new)
        self.page.fill('#password_confirmation', confirm if confirm is not None else new)
        self.submit_main_form()
