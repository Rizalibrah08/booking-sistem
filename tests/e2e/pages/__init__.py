"""Page Object Model untuk MBS Booking: selektor halaman dipisahkan dari logika uji."""
from .base import BasePage
from .login import LoginPage
from .booking import BookingFormPage, TicketPage
from .admin import AssetsPage, UsersPage, SawSettingsPage, NotificationsPage, ProfilePage

__all__ = ['BasePage', 'LoginPage', 'BookingFormPage', 'TicketPage', 'AssetsPage', 'UsersPage',
           'SawSettingsPage', 'NotificationsPage', 'ProfilePage']
