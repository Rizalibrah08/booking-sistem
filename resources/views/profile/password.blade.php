@extends(Auth::user()->hasAdminPanel() ? 'layouts.admin' : 'layouts.guru')
@section('title', 'Ganti Password')
@section('page-title', 'Ganti Password')
@section('page-subtitle', 'Perbarui password akun Anda')

@section('content')
<div class="max-w-md">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label for="current_password" class="form-label">Password Saat Ini</label>
                    <input type="password" id="current_password" name="current_password" class="form-input" autocomplete="current-password" required>
                    @error('current_password')<p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="form-label">Password Baru</label>
                    <input type="password" id="password" name="password" class="form-input" autocomplete="new-password" required>
                    <p class="text-[10px] text-slate-400 mt-1">Minimal 8 karakter.</p>
                    @error('password')<p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" autocomplete="new-password" required>
                </div>
                <div class="pt-2">
                    <button type="submit" class="btn-primary">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
