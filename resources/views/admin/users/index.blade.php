@extends('layouts.admin')
@section('title', 'Pengguna')
@section('page-title', 'Pengguna')
@section('page-subtitle', 'Kelola akun Admin, Kepala Sekolah, Guru, dan Staf')

@section('content')
<div class="space-y-4">
    <div class="card">
        <div class="card-body !py-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-2.5">
                <div class="min-w-[200px]">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Cari</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Nama atau email" class="form-input !py-1.5 text-xs mt-1">
                </div>
                <div class="min-w-[120px]">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Peran</label>
                    <select name="role" class="form-select !py-1.5 text-xs mt-1">
                        <option value="">Semua</option>
                        @foreach($roles as $role)
                        <option value="{{ $role }}" {{ request('role') === $role ? 'selected' : '' }}>{{ ucfirst($role) }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary !py-1.5 text-xs">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary !py-1.5 text-xs">Reset</a>
            </form>
        </div>
    </div>

    <div class="flex items-center justify-between">
        <p class="text-xs text-slate-500">Total <strong>{{ $users->total() }}</strong> pengguna aktif</p>
        <a href="{{ route('admin.users.create') }}" class="btn-primary">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Tambah Pengguna
        </a>
    </div>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Nama</th><th>Email</th><th>Peran</th><th class="text-center">Skor Jabatan</th><th class="text-center">Tiket</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    <tr>
                        <td class="font-bold text-slate-800">
                            {{ $user->name }}
                            @if($user->is(Auth::user()))<span class="text-[10px] text-slate-400 font-medium">(Anda)</span>@endif
                        </td>
                        <td class="text-xs">{{ $user->email }}</td>
                        <td class="text-xs capitalize">{{ $user->role }}</td>
                        <td class="text-center font-semibold text-slate-600">{{ $user->resolveJabatanScore() ?: '—' }}</td>
                        <td class="text-center font-semibold text-slate-600">{{ $user->peminjamans_count }}</td>
                        <td class="text-right">
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('admin.users.edit', $user) }}" class="px-2 py-1 text-[11px] font-semibold text-brand-600 hover:bg-brand-50 rounded-md transition-colors">Edit</a>
                                @unless($user->is(Auth::user()))
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Nonaktifkan akun ini? Riwayat tiketnya tetap tersimpan.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 rounded-md transition-colors">Nonaktifkan</button>
                                </form>
                                <form method="POST" action="{{ route('admin.users.anonymize', $user) }}" onsubmit="return confirm('Hapus data pribadi akun ini secara permanen? Nama dan email diganti anonim, akun dinonaktifkan, tiket tetap diarsipkan. Tindakan ini tidak bisa dibatalkan.')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-2 py-1 text-[11px] font-semibold text-slate-500 hover:bg-slate-100 rounded-md transition-colors" title="Hak penghapusan data (UU PDP)">Hapus Data Pribadi</button>
                                </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center py-8 text-slate-400 text-xs">Tidak ada pengguna yang cocok</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection
