<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Manajemen akun pengguna (khusus Admin).
 * Skor jabatan (C1) mengikuti peran: Kepsek 4, Guru 3, Staf 2, Admin 0.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . $request->input('q') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->withCount('peminjamans')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => User::ROLES]);
    }

    public function create(): View
    {
        return view('admin.users.create', ['roles' => User::ROLES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), $this->messages());
        $data['jabatan_score'] = User::JABATAN_SCORES[$data['role']] ?? 0;

        $user = User::create($data);
        ActivityLog::record('pengguna.dibuat', "Pengguna #{$user->id} ditambahkan dengan peran {$user->role}.", $user);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user, 'roles' => User::ROLES]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate($this->rules($user), $this->messages());

        if ($user->is(Auth::user()) && $data['role'] !== $user->role) {
            return back()->withInput()->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $data['jabatan_score'] = User::JABATAN_SCORES[$data['role']] ?? 0;

        $user->update($data);
        ActivityLog::record('pengguna.diubah', "Pengguna #{$user->id} diubah; peran {$user->role}" . (isset($data['password']) ? ', password direset.' : '.'), $user);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    /**
     * Nonaktifkan akun (soft delete). Riwayat tiketnya tetap tersimpan.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();
        ActivityLog::record('pengguna.dinonaktifkan', "Pengguna #{$user->id} dinonaktifkan (soft delete).", $user);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil dinonaktifkan.');
    }

    /**
     * Hapus data pribadi pengguna (hak penghapusan data, UU No. 27/2022 tentang PDP).
     *
     * Nama, email, dan password diganti nilai acak/anonim, notifikasinya dihapus,
     * lalu akun dinonaktifkan. Tiket peminjaman tetap disimpan sebagai arsip
     * sekolah tetapi tidak lagi bisa dikaitkan ke orang tersebut.
     */
    public function anonymize(User $user): RedirectResponse
    {
        if ($user->is(Auth::user())) {
            return back()->with('error', 'Anda tidak dapat menghapus data pribadi akun Anda sendiri.');
        }

        $user->forceFill([
            'name'           => "Pengguna Terhapus #{$user->id}",
            'email'          => "terhapus-{$user->id}@anonim.invalid",
            'password'       => Str::random(64),
            'remember_token' => null,
        ])->save();
        $user->notifications()->delete();
        $user->delete();

        ActivityLog::record('pengguna.dianonimkan', "Data pribadi pengguna #{$user->id} dihapus atas permintaan subjek data; tiket tetap diarsipkan secara anonim.", $user);

        return redirect()->route('admin.users.index')->with('success', 'Data pribadi pengguna berhasil dihapus dan akun dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(?User $user = null): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role'     => ['required', Rule::in(User::ROLES)],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required'      => 'Nama wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email sudah dipakai akun lain.',
            'role.required'      => 'Peran wajib dipilih.',
            'role.in'            => 'Peran tidak valid.',
            'password.required'  => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min'       => 'Password minimal 8 karakter.',
        ];
    }
}
