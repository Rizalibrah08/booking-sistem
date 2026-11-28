<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\PeminjamanController as AdminPeminjamanController;
use App\Http\Controllers\Admin\SawSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\PeminjamanController as GuruPeminjamanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// ══════════════════════════════════════════════════════════════════
// Guest Routes
// ══════════════════════════════════════════════════════════════════
Route::middleware('guest')->group(function () {
    Route::get('/',      fn () => redirect()->route('login'));
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ══════════════════════════════════════════════════════════════════
// Semua pengguna yang login: profil & notifikasi
// ══════════════════════════════════════════════════════════════════
Route::middleware('auth')->group(function () {
    Route::get('/profil/password', [ProfileController::class, 'editPassword'])
        ->name('profile.password.edit');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])
        ->name('profile.password.update');

    Route::get('/notifikasi', [NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])
        ->name('notifications.read-all');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'read'])
        ->name('notifications.read');
});

// ══════════════════════════════════════════════════════════════════
// Admin & Kepsek Routes (prefix: /admin)
// ══════════════════════════════════════════════════════════════════
Route::middleware(['auth', 'role:admin,kepsek'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        // Asset CRUD
        Route::resource('assets', AssetController::class)
            ->except(['show']);

        // Peminjaman Management
        Route::get('/peminjamans', [AdminPeminjamanController::class, 'index'])
            ->name('peminjamans.index');

        Route::get('/peminjamans/export', [AdminPeminjamanController::class, 'export'])
            ->name('peminjamans.export');

        Route::get('/peminjamans/create', [AdminPeminjamanController::class, 'create'])
            ->name('peminjamans.create');

        Route::post('/peminjamans', [AdminPeminjamanController::class, 'store'])
            ->name('peminjamans.store');

        Route::get('/peminjamans/{peminjaman}', [AdminPeminjamanController::class, 'show'])
            ->name('peminjamans.show');

        Route::put('/peminjamans/{peminjaman}/cancel', [AdminPeminjamanController::class, 'cancel'])
            ->name('peminjamans.cancel');

        // ── Khusus Admin ────────────────────────────────────────────
        Route::middleware('role:admin')->group(function () {
            Route::resource('users', UserController::class)
                ->except(['show']);
            Route::delete('/users/{user}/anonymize', [UserController::class, 'anonymize'])
                ->name('users.anonymize');

            Route::get('/audit', [ActivityLogController::class, 'index'])
                ->name('audit.index');

            Route::get('/pengaturan/saw', [SawSettingController::class, 'edit'])
                ->name('settings.saw.edit');
            Route::put('/pengaturan/saw', [SawSettingController::class, 'update'])
                ->name('settings.saw.update');
            Route::delete('/pengaturan/saw', [SawSettingController::class, 'reset'])
                ->name('settings.saw.reset');
        });
    });

// ══════════════════════════════════════════════════════════════════
// Guru & Staf Routes
// ══════════════════════════════════════════════════════════════════
Route::middleware(['auth', 'role:guru,staf'])
    ->name('guru.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])
            ->name('dashboard');

        // Peminjaman
        Route::get('/peminjamans', [GuruPeminjamanController::class, 'index'])
            ->name('peminjamans.index');

        Route::get('/peminjamans/create', [GuruPeminjamanController::class, 'create'])
            ->name('peminjamans.create');

        Route::post('/peminjamans', [GuruPeminjamanController::class, 'store'])
            ->name('peminjamans.store');

        Route::get('/peminjamans/{peminjaman}', [GuruPeminjamanController::class, 'show'])
            ->name('peminjamans.show');

        Route::put('/peminjamans/{peminjaman}/cancel', [GuruPeminjamanController::class, 'cancel'])
            ->name('peminjamans.cancel');
    });
