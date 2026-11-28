from .base import BasePage


class LoginPage(BasePage):
    EMAIL = 'input[name=email]'
    PASSWORD = 'input[name=password]'
    SUBMIT = 'form button[type=submit]'

    def login(self, email: str, password: str):
        self.page.context.clear_cookies()
        self.open('/login')
        self.page.fill(self.EMAIL, email)
        self.page.fill(self.PASSWORD, password)
        self.click_and_wait(self.SUBMIT)
        return self

    def submit_empty(self) -> str:
        """Kirim form kosong; kembalikan pesan validasi browser pada kolom email."""
        self.page.context.clear_cookies()
        self.open('/login')
        self.page.click(self.SUBMIT)
        return self.page.evaluate(f"document.querySelector('{self.EMAIL}').validationMessage")
