<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Alur halaman yang sebelumnya hanya diuji E2E: tiket milik Guru/Staf,
 * CRUD aset, ubah pengguna, notifikasi, dan logout.
 */
class CrudPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $guru;
    private User $staf;
    private Asset $asset;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2030-01-01 10:00:00');

        $this->admin = $this->user('admin');
        $this->guru  = $this->user('guru');
        $this->staf  = $this->user('staf');
        $this->asset = Asset::create(['nama_aset' => 'Aula', 'kategori' => 'ruangan', 'status' => 'tersedia']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role): User
    {
        return User::create(['name' => ucfirst($role), 'email' => "{$role}@test.local", 'password' => 'password',
            'role' => $role, 'jabatan_score' => User::JABATAN_SCORES[$role] ?? 0]);
    }

    private function ticket(User $owner, string $status = 'approved'): Peminjaman
    {
        return Peminjaman::create(['user_id' => $owner->id, 'asset_id' => $this->asset->id, 'tgl_pakai' => '2030-01-10',
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'tujuan' => 'Rapat', 'urgensi_score' => 2,
            'lead_time_score' => 3, 'status' => $status]);
    }

    public function test_guru_pages_list_create_and_show_own_ticket(): void
    {
        $own = $this->ticket($this->guru);

        $this->actingAs($this->guru)->get(route('guru.peminjamans.index'))->assertOk()->assertSee($own->ticketCode());
        $this->actingAs($this->guru)->get(route('guru.peminjamans.create'))->assertOk()->assertSee('Aula');
        $this->actingAs($this->guru)->get(route('guru.peminjamans.show', $own))->assertOk()->assertSee($own->ticketCode());
    }

    public function test_guru_cannot_view_or_cancel_others_ticket(): void
    {
        $other = $this->ticket($this->staf);

        $this->actingAs($this->guru)->get(route('guru.peminjamans.show', $other))->assertForbidden();
        $this->actingAs($this->guru)->put(route('guru.peminjamans.cancel', $other), ['cancel_reason' => 'x'])->assertForbidden();
        $this->assertSame('approved', $other->refresh()->status);
    }

    public function test_guru_cancel_rules(): void
    {
        $rejected = $this->ticket($this->guru, 'rejected');
        $this->actingAs($this->guru)->put(route('guru.peminjamans.cancel', $rejected), ['cancel_reason' => 'x'])
            ->assertSessionHas('error');

        $approved = $this->ticket($this->guru);
        $this->actingAs($this->guru)->put(route('guru.peminjamans.cancel', $approved), ['cancel_reason' => ''])
            ->assertSessionHasErrors('cancel_reason');
        $this->actingAs($this->guru)->put(route('guru.peminjamans.cancel', $approved), ['cancel_reason' => 'Batal rapat'])
            ->assertSessionHas('success');
        $this->assertStringStartsWith('Dibatalkan oleh peminjam:', $approved->refresh()->cancel_reason);
    }

    public function test_asset_create_edit_update(): void
    {
        $this->actingAs($this->admin)->get(route('admin.assets.index'))->assertOk()->assertSee('Aula');
        $this->actingAs($this->admin)->get(route('admin.assets.create'))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.assets.store'), [
            'nama_aset' => 'Proyektor', 'kategori' => 'alat', 'status' => 'tersedia', 'is_restricted_for_student' => 1,
        ])->assertRedirect(route('admin.assets.index'));

        $p = Asset::where('nama_aset', 'Proyektor')->sole();
        $this->assertTrue($p->is_restricted_for_student);

        $this->actingAs($this->admin)->get(route('admin.assets.edit', $p))->assertOk()->assertSee('Proyektor');
        $this->actingAs($this->admin)->put(route('admin.assets.update', $p), [
            'nama_aset' => 'Proyektor Epson', 'kategori' => 'alat', 'status' => 'maintenance',
        ])->assertRedirect(route('admin.assets.index'));

        $p->refresh();
        $this->assertSame('maintenance', $p->status);
        $this->assertFalse($p->is_restricted_for_student);
        $this->assertDatabaseHas('activity_logs', ['action' => 'aset.diubah', 'subject_id' => $p->id]);
    }

    public function test_user_edit_update_and_self_role_guard(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users.edit', $this->staf))->assertOk()->assertSee('staf@test.local');
        $this->actingAs($this->admin)->put(route('admin.users.update', $this->staf), [
            'name' => 'Staf Baru', 'email' => 'staf@test.local', 'role' => 'guru', 'password' => '', 'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame(3, $this->staf->refresh()->jabatan_score);

        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => 'Admin', 'email' => 'admin@test.local', 'role' => 'staf',
        ])->assertSessionHas('error');
        $this->assertSame('admin', $this->admin->refresh()->role);

        $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'guru', 'q' => 'Staf']))
            ->assertOk()->assertSee('Staf Baru');
    }

    public function test_notifications_read_all_and_logout(): void
    {
        $t = $this->ticket($this->guru);
        $this->actingAs($this->admin)->put(route('admin.peminjamans.cancel', $t), ['cancel_reason' => 'Perbaikan']);
        $this->assertSame(1, $this->guru->unreadNotifications()->count());

        $this->actingAs($this->guru)->post(route('notifications.read-all'))->assertSessionHas('success');
        $this->assertSame(0, $this->guru->unreadNotifications()->count());

        $this->actingAs($this->guru)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $this->post('/login', ['email' => 'admin@test.local', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }
}
