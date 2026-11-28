<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\SawCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConflictResolutionTest extends TestCase
{
    use RefreshDatabase;

    private Asset $asset;
    private User $guru;
    private User $staf;
    private User $kepsek;

    protected function setUp(): void
    {
        parent::setUp();

        $this->asset  = Asset::create(['nama_aset' => 'Aula', 'kategori' => 'ruangan', 'status' => 'tersedia']);
        $this->guru   = $this->makeUser('guru', 3);
        $this->staf   = $this->makeUser('staf', 2);
        $this->kepsek = $this->makeUser('kepsek', 4);
    }

    private function makeUser(string $role, int $score, string $handle = ''): User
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

    private function book(User $user, string $start, string $end, int $urgensi, int $leadTime, string $status = 'approved'): Peminjaman
    {
        return Peminjaman::create([
            'user_id'         => $user->id,
            'asset_id'        => $this->asset->id,
            'tgl_pakai'       => '2030-01-10',
            'jam_mulai'       => $start,
            'jam_selesai'     => $end,
            'tujuan'          => 'Test',
            'urgensi_score'   => $urgensi,
            'lead_time_score' => $leadTime,
            'status'          => $status,
        ]);
    }

    private function submit(User $user, string $start, string $end, int $urgensi, int $leadTime): Peminjaman
    {
        $new = $this->book($user, $start, $end, $urgensi, $leadTime, 'pending');
        app(SawCalculatorService::class)->resolveConflictsFor($new);

        return $new->refresh();
    }

    public function test_no_conflict_is_auto_approved(): void
    {
        $new = $this->submit($this->guru, '08:00', '10:00', 3, 2);

        $this->assertSame('approved', $new->status);
    }

    /**
     * T-02: A (08–10) dan C (10:30–12) tidak saling bentrok. B (09–11) yang
     * kalah SAW hanya boleh menolak dirinya sendiri; A dan C tetap approved.
     */
    public function test_losing_request_does_not_reject_non_overlapping_bookings(): void
    {
        $a = $this->book($this->guru, '08:00', '10:00', 4, 3);
        $c = $this->book($this->guru, '10:30', '12:00', 4, 3);

        $b = $this->submit($this->staf, '09:00', '11:00', 1, 1);

        $this->assertSame('rejected', $b->status);
        $this->assertSame('approved', $a->refresh()->status);
        $this->assertSame('approved', $c->refresh()->status);
    }

    /**
     * T-02: sebelumnya, bila A menang, C ikut ditolak padahal tidak bentrok
     * dengan A. Sekarang B ditolak dan A maupun C tetap berjalan.
     */
    public function test_existing_winner_does_not_knock_out_other_existing_bookings(): void
    {
        $a = $this->book($this->guru, '08:00', '10:00', 4, 3); // terkuat
        $c = $this->book($this->staf, '10:30', '12:00', 1, 1); // terlemah

        $b = $this->submit($this->guru, '09:00', '11:00', 3, 2);

        $this->assertSame('rejected', $b->status);
        $this->assertStringContainsString("kalah dari #{$a->id}", $b->cancel_reason);
        $this->assertSame('approved', $a->refresh()->status);
        $this->assertSame('approved', $c->refresh()->status);
    }

    public function test_winning_request_rejects_only_what_overlaps_it(): void
    {
        $a     = $this->book($this->staf, '08:00', '10:00', 1, 1);
        $other = $this->book($this->staf, '13:00', '14:00', 1, 1); // tidak bentrok dengan siapa pun

        $b = $this->submit($this->guru, '09:00', '11:00', 4, 3);

        $this->assertSame('approved', $b->status);
        $this->assertNotNull($b->saw_final_score);
        $this->assertSame('rejected', $a->refresh()->status);
        $this->assertNotNull($a->saw_final_score);
        $this->assertSame('approved', $other->refresh()->status);
    }

    public function test_veto_holder_rejects_only_the_new_request(): void
    {
        $veto = $this->book($this->kepsek, '08:00', '10:00', 2, 1);
        $c    = $this->book($this->staf, '10:30', '12:00', 1, 1);

        $b = $this->submit($this->guru, '09:00', '11:00', 4, 3);

        $this->assertSame('rejected', $b->status);
        $this->assertStringContainsString('Hak Veto', $b->cancel_reason);
        $this->assertSame('approved', $veto->refresh()->status);
        $this->assertSame('approved', $c->refresh()->status);
    }

    /**
     * T-01 end-to-end: dengan jabatan & urgensi sama, pengaju H-7 mengalahkan
     * pengaju mendadak.
     */
    public function test_earlier_submitter_beats_last_minute_request(): void
    {
        $early = $this->book($this->guru, '08:00', '10:00', 3, 3);

        $late = $this->submit($this->makeUser('guru', 3, 'guru2'), '08:00', '10:00', 3, 1);

        $this->assertSame('rejected', $late->status);
        $this->assertSame('approved', $early->refresh()->status);
    }
}
