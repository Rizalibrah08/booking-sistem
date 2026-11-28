<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use App\Notifications\PeminjamanStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private Asset $asset;
    private User $admin;
    private User $kepsek;
    private User $guru;
    private User $staf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Carbon::setTestNow('2030-01-01 10:00:00');

        $this->asset  = Asset::create(['nama_aset' => 'Aula', 'kategori' => 'ruangan', 'status' => 'tersedia']);
        $this->admin  = $this->user('admin', 0);
        $this->kepsek = $this->user('kepsek', 4);
        $this->guru   = $this->user('guru', 3);
        $this->staf   = $this->user('staf', 2);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role, int $score, string $handle = ''): User
    {
        $handle = $handle ?: $role;

        return User::create([
            'name'          => ucfirst($handle),
            'email'         => "{$handle}@test.local",
            'password'      => 'password',
            'role'          => $role,
            'jabatan_score' => $score,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return array_merge([
            'asset_id'      => $this->asset->id,
            'tgl_pakai'     => '2030-01-10',
            'jam_mulai'     => '08:00',
            'jam_selesai'   => '10:00',
            'tujuan'        => 'Kegiatan',
            'urgensi_score' => 3,
        ], $overrides);
    }

    private function existing(User $owner, string $start, string $end, int $urgensi, int $lead, string $date = '2030-01-10'): Peminjaman
    {
        return Peminjaman::create([
            'user_id'         => $owner->id,
            'asset_id'        => $this->asset->id,
            'tgl_pakai'       => $date,
            'jam_mulai'       => $start,
            'jam_selesai'     => $end,
            'tujuan'          => 'Lama',
            'urgensi_score'   => $urgensi,
            'lead_time_score' => $lead,
            'status'          => 'approved',
        ]);
    }

    // ── Pengajuan & notifikasi ───────────────────────────────────────

    public function test_guru_submission_without_conflict_is_approved(): void
    {
        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), $this->form())
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', Peminjaman::sole()->status);
    }

    public function test_displaced_owner_is_notified_when_new_request_wins(): void
    {
        Notification::fake();
        $loser = $this->existing($this->staf, '08:00', '10:00', 1, 1);

        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), $this->form(['urgensi_score' => 4]))
            ->assertSessionHas('info');

        $this->assertSame('rejected', $loser->refresh()->status);
        Notification::assertSentTo($this->staf, PeminjamanStatusChanged::class);
        Notification::assertNotSentTo($this->guru, PeminjamanStatusChanged::class);
    }

    public function test_no_notification_when_new_request_loses(): void
    {
        Notification::fake();
        $winner = $this->existing($this->guru, '08:00', '10:00', 4, 3);

        $this->actingAs($this->staf)->post(route('guru.peminjamans.store'), $this->form(['urgensi_score' => 1]))
            ->assertSessionHas('error');

        $this->assertSame('approved', $winner->refresh()->status);
        Notification::assertNothingSent();
    }

    public function test_kepsek_veto_rejects_conflicts_and_notifies_owner(): void
    {
        Notification::fake();
        $guruBooking = $this->existing($this->guru, '09:00', '11:00', 4, 3);

        $this->actingAs($this->kepsek)->post(route('admin.peminjamans.store'), $this->form())
            ->assertSessionHas('success');

        $kepsekBooking = Peminjaman::where('user_id', $this->kepsek->id)->sole();
        $this->assertSame('approved', $kepsekBooking->status);
        $this->assertSame('rejected', $guruBooking->refresh()->status);
        $this->assertStringContainsString('Hak Veto', $guruBooking->cancel_reason);
        Notification::assertSentTo($this->guru, PeminjamanStatusChanged::class);
    }

    public function test_notification_is_stored_and_listed(): void
    {
        $this->existing($this->staf, '08:00', '10:00', 1, 1);
        $this->actingAs($this->guru)->post(route('guru.peminjamans.store'), $this->form(['urgensi_score' => 4]));

        $this->assertSame(1, $this->staf->unreadNotifications()->count());

        $this->actingAs($this->staf)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Anda ditolak karena jadwalnya diambil');

        $id = $this->staf->notifications()->first()->id;
        $this->actingAs($this->staf)->get(route('notifications.read', $id))->assertRedirect();
        $this->assertSame(0, $this->staf->unreadNotifications()->count());
    }

    // ── Validasi ─────────────────────────────────────────────────────

    public function test_start_time_in_the_past_today_is_rejected(): void
    {
        $this->actingAs($this->guru)
            ->post(route('guru.peminjamans.store'), $this->form(['tgl_pakai' => '2030-01-01', 'jam_mulai' => '09:00', 'jam_selesai' => '11:00']))
            ->assertSessionHasErrors('jam_mulai');

        $this->actingAs($this->guru)
            ->post(route('guru.peminjamans.store'), $this->form(['tgl_pakai' => '2030-01-01', 'jam_mulai' => '13:00', 'jam_selesai' => '14:00']))
            ->assertSessionHasNoErrors();
    }

    public function test_student_guarantor_must_be_a_guru(): void
    {
        $student = ['is_student_borrower' => 1, 'nama_siswa' => 'Ahmad'];

        $this->actingAs($this->admin)
            ->post(route('admin.peminjamans.store'), $this->form($student + ['guarantor_id' => $this->staf->id]))
            ->assertSessionHasErrors('guarantor_id');

        $this->actingAs($this->admin)
            ->post(route('admin.peminjamans.store'), $this->form($student + ['guarantor_id' => $this->guru->id]))
            ->assertSessionHasNoErrors();
    }

    // ── Pembatalan ───────────────────────────────────────────────────

    public function test_admin_cannot_cancel_rejected_ticket(): void
    {
        $ticket = $this->existing($this->guru, '08:00', '10:00', 3, 3);
        $ticket->update(['status' => 'rejected', 'cancel_reason' => 'Alasan asli']);

        $this->actingAs($this->admin)
            ->put(route('admin.peminjamans.cancel', $ticket), ['cancel_reason' => 'Coba lagi'])
            ->assertSessionHas('error');

        $ticket->refresh();
        $this->assertSame('rejected', $ticket->status);
        $this->assertSame('Alasan asli', $ticket->cancel_reason);
    }

    public function test_admin_cancel_notifies_owner(): void
    {
        Notification::fake();
        $ticket = $this->existing($this->guru, '08:00', '10:00', 3, 3);

        $this->actingAs($this->admin)
            ->put(route('admin.peminjamans.cancel', $ticket), ['cancel_reason' => 'Aula diperbaiki'])
            ->assertSessionHas('success');

        $this->assertSame('canceled', $ticket->refresh()->status);
        $this->assertStringContainsString('Aula diperbaiki', $ticket->cancel_reason);
        Notification::assertSentTo($this->guru, PeminjamanStatusChanged::class);
    }

    // ── Aset ─────────────────────────────────────────────────────────

    public function test_asset_with_upcoming_active_booking_cannot_be_deleted(): void
    {
        $this->existing($this->guru, '08:00', '10:00', 3, 3);

        $this->actingAs($this->admin)->delete(route('admin.assets.destroy', $this->asset))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($this->asset);
    }

    public function test_deleting_asset_keeps_booking_history(): void
    {
        $past = $this->existing($this->guru, '08:00', '10:00', 3, 3, '2029-12-01');

        $this->actingAs($this->admin)->delete(route('admin.assets.destroy', $this->asset))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($this->asset);
        $this->assertDatabaseHas('peminjamans', ['id' => $past->id]);
        $this->assertSame('Aula', $past->refresh()->asset->nama_aset);

        $this->actingAs($this->admin)->get(route('admin.peminjamans.show', $past))->assertOk();
    }

    // ── Dashboard ────────────────────────────────────────────────────

    public function test_dashboards_count_todays_bookings(): void
    {
        $this->existing($this->guru, '13:00', '14:00', 3, 1, '2030-01-01');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['peminjaman_hari_ini'] === 1);

        $this->actingAs($this->guru)->get(route('guru.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['hari_ini'] === 1);
    }

    // ── Ekspor ───────────────────────────────────────────────────────

    public function test_export_csv_respects_date_range(): void
    {
        $inRange  = $this->existing($this->guru, '08:00', '10:00', 3, 3, '2030-01-10');
        $outRange = $this->existing($this->guru, '08:00', '10:00', 3, 3, '2030-02-10');

        $response = $this->actingAs($this->kepsek)
            ->get(route('admin.peminjamans.export', ['dari' => '2030-01-01', 'sampai' => '2030-01-31']));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString($inRange->ticketCode(), $csv);
        $this->assertStringNotContainsString($outRange->ticketCode(), $csv);
    }

    public function test_guru_cannot_export(): void
    {
        $this->actingAs($this->guru)->get(route('admin.peminjamans.export'))->assertForbidden();
    }
}
