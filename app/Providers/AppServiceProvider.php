<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Jejak audit autentikasi. Email/password yang dicoba tidak disimpan;
        // bila email cocok dengan akun, pelaku dirujuk lewat user_id saja.
        Event::listen(Login::class, function (Login $event) {
            $user = $event->user instanceof User ? $event->user : null;
            ActivityLog::record('auth.login', 'Login berhasil.', $user, $user?->id);
        });

        Event::listen(Failed::class, function (Failed $event) {
            $user = $event->user instanceof User
                ? $event->user
                : User::where('email', $event->credentials['email'] ?? null)->first();
            ActivityLog::record(
                'auth.gagal',
                $user ? 'Login gagal: password salah.' : 'Login gagal: email tidak terdaftar.',
                $user,
                $user?->getKey()
            );
        });
    }
}
