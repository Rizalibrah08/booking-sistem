@php $editing = isset($user); @endphp
<div>
    <label for="name" class="form-label">Nama Lengkap</label>
    <input type="text" id="name" name="name" value="{{ old('name', $user->name ?? '') }}" class="form-input" required>
    @error('name')<p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>@enderror
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <div>
        <label for="email" class="form-label">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="form-input" required>
        @error('email')<p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="role" class="form-label">Peran</label>
        <select id="role" name="role" class="form-select" required>
            <option value="">— Pilih —</option>
            @foreach($roles as $role)
            <option value="{{ $role }}" {{ old('role', $user->role ?? '') === $role ? 'selected' : '' }}>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        <p class="text-[10px] text-slate-400 mt-1">Skor jabatan SAW otomatis: Kepsek 4, Guru 3, Staf 2, Admin tidak ikut SAW.</p>
        @error('role')<p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>@enderror
    </div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <div>
        <label for="password" class="form-label">Password {{ $editing ? 'Baru' : '' }}</label>
        <input type="password" id="password" name="password" class="form-input" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
        <p class="text-[10px] text-slate-400 mt-1">Minimal 8 karakter.{{ $editing ? ' Kosongkan bila tidak diubah.' : '' }}</p>
        @error('password')<p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-input" autocomplete="new-password" {{ $editing ? '' : 'required' }}>
    </div>
</div>
