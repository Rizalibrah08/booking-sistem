<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\SawCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kepsek;
    private User $guru;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->admin  = $this->user('admin');
        $this->kepsek = $this->user('kepsek');
        $this->guru   = $this->user('guru');
    }

    private function user(string $role, string $handle = ''): User
    {
        $handle = $handle ?: $role;

        return User::create([
            'name'          => ucfirst($handle),
            'email'         => "{$handle}@test.local",
            'password'      => 'password',
            'role'          => $role,
            'jabatan_score' => User::JABATAN_SCORES[$role] ?? 0,
        ]);
    }

    // ── Halaman dapat dibuka ─────────────────────────────────────────

    public function test_new_pages_render(): void
    {
        foreach (['admin.users.index', 'admin.users.create', 'admin.settings.saw.edit', 'admin.peminjamans.index', 'notifications.index', 'profile.password.edit'] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }

        $this->actingAs($this->guru)->get(route('profile.password.edit'))->assertOk();
        $this->actingAs($this->guru)->get(route('notifications.index'))->assertOk();
    }

    // ── Manajemen pengguna ───────────────────────────────────────────

    public function test_admin_creates_user_with_role_based_score(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name'                  => 'Guru Baru',
            'email'                 => 'baru@test.local',
            'role'                  => 'staf',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::where('email', 'baru@test.local')->sole();
        $this->assertSame(2, $user->jabatan_score);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_only_admin_manages_users_and_settings(): void
    {
        $this->actingAs($this->kepsek)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->kepsek)->get(route('admin.settings.saw.edit'))->assertForbidden();
        $this->actingAs($this->guru)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_admin_cannot_delete_self(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($this->admin);
    }

    public function test_deactivated_user_cannot_login_and_keeps_history(): void
    {
        $asset = Asset::create(['nama_aset' => 'Lab', 'kategori' => 'ruangan', 'status' => 'tersedia']);
        $ticket = Peminjaman::create([
            'user_id' => $this->guru->id, 'asset_id' => $asset->id, 'tgl_pakai' => '2029-01-01',
            'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'tujuan' => 'x',
            'urgensi_score' => 3, 'lead_time_score' => 3, 'status' => 'approved',
        ]);

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $this->guru))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($this->guru);
        $this->assertSame('Guru', $ticket->refresh()->user->name);

        auth()->logout();
        $this->post('/login', ['email' => 'guru@test.local', 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    // ── Ganti password ───────────────────────────────────────────────

    public function test_user_changes_own_password(): void
    {
        $this->actingAs($this->guru)->put(route('profile.password.update'), [
            'current_password'      => 'salah',
            'password'              => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->guru)->put(route('profile.password.update'), [
            'current_password'      => 'password',
            'password'              => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('passwordbaru1', $this->guru->refresh()->password));
    }

    // ── Bobot SAW ────────────────────────────────────────────────────

    public function test_weights_must_sum_to_one(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.settings.saw.update'), ['C1' => 0.5, 'C2' => 0.5, 'C3' => 0.5])
            ->assertSessionHas('error');

        $this->assertSame(SawCalculatorService::getWeights(), SawCalculatorService::currentWeights());
    }

    public function test_saved_weights_change_the_outcome(): void
    {
        // Hanya lead time yang diperhitungkan.
        $this->actingAs($this->admin)
            ->put(route('admin.settings.saw.update'), ['C1' => 0, 'C2' => 0, 'C3' => 1])
            ->assertSessionHas('success');

        $this->assertEqualsWithDelta(1.0, SawCalculatorService::currentWeights()['C3'], 0.0001);

        $asset = Asset::create(['nama_aset' => 'Aula', 'kategori' => 'ruangan', 'status' => 'tersedia']);
        $staf  = $this->user('staf');

        // Guru (jabatan & urgensi lebih tinggi) tetapi mengajukan mendadak.
        $guruTicket = Peminjaman::create([
            'user_id' => $this->guru->id, 'asset_id' => $asset->id, 'tgl_pakai' => '2030-01-10',
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'tujuan' => 'x',
            'urgensi_score' => 4, 'lead_time_score' => 1, 'status' => 'approved',
        ]);
        $stafTicket = Peminjaman::create([
            'user_id' => $staf->id, 'asset_id' => $asset->id, 'tgl_pakai' => '2030-01-10',
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'tujuan' => 'x',
            'urgensi_score' => 1, 'lead_time_score' => 3, 'status' => 'pending',
        ]);

        app(SawCalculatorService::class)->resolveConflictsFor($stafTicket);

        $this->assertSame('approved', $stafTicket->refresh()->status);
        $this->assertSame('rejected', $guruTicket->refresh()->status);

        // Reset ke default.
        $this->actingAs($this->admin)->delete(route('admin.settings.saw.reset'));
        $this->assertSame(SawCalculatorService::getWeights(), SawCalculatorService::currentWeights());
    }
}
