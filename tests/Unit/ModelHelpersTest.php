<?php

namespace Tests\Unit;

use App\Models\Peminjaman;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit test aturan bisnis kecil pada model (tanpa basis data).
 */
class ModelHelpersTest extends TestCase
{
    /**
     * @return array<string, array{string, int, int}>
     */
    public static function jabatan(): array
    {
        return [
            'kepsek default'           => ['kepsek', 0, 4],
            'guru default'             => ['guru', 0, 3],
            'staf default'             => ['staf', 0, 2],
            'admin tidak ikut SAW'     => ['admin', 0, 0],
            'skor eksplisit diutamakan' => ['staf', 5, 5],
        ];
    }

    #[DataProvider('jabatan')]
    public function test_resolve_jabatan_score(string $role, int $stored, int $expected): void
    {
        $user = new User(['role' => $role, 'jabatan_score' => $stored]);

        $this->assertSame($expected, $user->resolveJabatanScore());
    }

    public function test_admin_panel_only_for_admin_and_kepsek(): void
    {
        $this->assertTrue((new User(['role' => 'admin']))->hasAdminPanel());
        $this->assertTrue((new User(['role' => 'kepsek']))->hasAdminPanel());
        $this->assertFalse((new User(['role' => 'guru']))->hasAdminPanel());
        $this->assertFalse((new User(['role' => 'staf']))->hasAdminPanel());
    }

    /**
     * State transition: hanya pending/approved yang boleh dibatalkan.
     *
     * @return array<string, array{string, bool, string}>
     */
    public static function statuses(): array
    {
        return [
            'pending'  => ['pending', true, 'menunggu'],
            'approved' => ['approved', true, 'disetujui'],
            'rejected' => ['rejected', false, 'ditolak'],
            'canceled' => ['canceled', false, 'dibatalkan'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_status_rules(string $status, bool $cancelable, string $label): void
    {
        $p = new Peminjaman(['status' => $status]);

        $this->assertSame($cancelable, $p->isCancelable());
        $this->assertSame($label, $p->statusLabel());
    }

    public function test_ticket_code_and_urgency_label(): void
    {
        $p = new Peminjaman(['urgensi_score' => 4]);
        $p->id = 7;

        $this->assertSame('#TKT-0007', $p->ticketCode());
        $this->assertSame('Ujian', $p->getUrgensiLabel());
        $this->assertSame('Tidak Diketahui', (new Peminjaman(['urgensi_score' => 9]))->getUrgensiLabel());
    }
}
