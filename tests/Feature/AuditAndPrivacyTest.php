<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Jejak audit (P1: waktu, pengguna, tindakan) dan hak penghapusan data pribadi (P9: UU PDP).
 */
class AuditAndPrivacyTest extends TestCase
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

        $this->admin = $this->user('admin', 0);
        $this->guru  = $this->user('guru', 3);
        $this->staf  = $this->user('staf', 2);
        $this->asset = Asset::create(['nama_aset' => 'Aula', 'kategori' => 'ruangan', 'status' => 'tersedia']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role, int $score): User
    {
        return User::create(['name' => ucfirst($role), 'email' => "{$role}@test.local", 'password' => 'password', 'role' => $role, 'jabatan_score' => $score]);
    }

    private function form(array $o = []): array
    {
        return array_merge(['asset_id' => $this->asset->id, 'tgl_pakai' => '2030-01-10', 'jam_mulai' => '08:00',
            'jam_selesai' => '10:00', 'tujuan' => 'Kegiatan', 'urgensi_score' => 3], $o);
    }

    public function test_login_success_and_failure_are_audited_without_password(): void
    {
        $this->post('/login', ['email' => 'guru@test.local', 'password' => 'salah123']);
        $this->post('/login', ['email' => 'guru@test.local', 'password' => 'password']);

        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.gagal', 'user_id' => $this->guru->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $this->guru->id]);
        $this->assertSame(0, ActivityLog::where('description', 'like', '%salah123%')->count());
    }

    public function test_booking_decisions_are_audited(): void
    {
        $this->actingAs($this->staf)->post(route('guru.peminjamans.store'), $this->form(['urgensi_score' => 1]));
        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), $this->form(['urgensi_score' => 4]));

        $loser = Peminjaman::where('user_id', $this->staf->id)->sole();
        $this->assertDatabaseHas('activity_logs', ['action' => 'peminjaman.dibuat', 'user_id' => $this->staf->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'peminjaman.tergeser', 'subject_id' => $loser->id, 'user_id' => $this->guru->id]);
    }

    public function test_audit_page_is_admin_only_and_filterable(): void
    {
        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), $this->form());

        $this->actingAs($this->admin)->get(route('admin.audit.index', ['action' => 'peminjaman.dibuat']))
            ->assertOk()
            ->assertSee('Tiket diajukan')
            ->assertSee('#TKT-0001');

        $this->actingAs($this->guru)->get(route('admin.audit.index'))->assertForbidden();
    }

    public function test_anonymize_removes_personal_data_but_keeps_ticket_history(): void
    {
        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), $this->form());
        $ticket = Peminjaman::sole();

        $this->actingAs($this->admin)->delete(route('admin.users.anonymize', $this->guru))
            ->assertSessionHas('success');

        $guru = User::withTrashed()->find($this->guru->id);
        $this->assertTrue($guru->trashed());
        $this->assertSame("Pengguna Terhapus #{$guru->id}", $guru->name);
        $this->assertStringEndsWith('@anonim.invalid', $guru->email);
        $this->assertDatabaseMissing('users', ['email' => 'guru@test.local']);
        $this->assertSame("Pengguna Terhapus #{$guru->id}", $ticket->refresh()->user->name);
        $this->assertDatabaseHas('activity_logs', ['action' => 'pengguna.dianonimkan', 'subject_id' => $guru->id]);

        auth()->logout();
        $this->post('/login', ['email' => 'guru@test.local', 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_admin_cannot_anonymize_self(): void
    {
        $this->actingAs($this->admin)->delete(route('admin.users.anonymize', $this->admin))
            ->assertSessionHas('error');

        $this->assertSame('admin@test.local', $this->admin->refresh()->email);
    }
}
