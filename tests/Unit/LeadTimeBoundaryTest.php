<?php

namespace Tests\Unit;

use App\Services\SawCalculatorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Boundary value analysis (P2: uji x−1, x, x+1) untuk skor lead time.
 * Batas aturan: < 3 hari = 1, 3–6 hari = 2, ≥ 7 hari = 3.
 */
class LeadTimeBoundaryTest extends TestCase
{
    /**
     * @return array<string, array{int, int}>
     */
    public static function boundaries(): array
    {
        return [
            'hari H (0 hari)'          => [0, 1],
            'batas 3: x−1 (2 hari)'    => [2, 1],
            'batas 3: x (3 hari)'      => [3, 2],
            'batas 3: x+1 (4 hari)'    => [4, 2],
            'batas 7: x−1 (6 hari)'    => [6, 2],
            'batas 7: x (7 hari)'      => [7, 3],
            'batas 7: x+1 (8 hari)'    => [8, 3],
            'jauh hari (30 hari)'      => [30, 3],
            'tanggal lampau (−1 hari)' => [-1, 1],
        ];
    }

    #[DataProvider('boundaries')]
    public function test_lead_time_boundaries(int $days, int $expected): void
    {
        $submit = '2026-05-10';
        $pakai  = date('Y-m-d', strtotime("{$submit} {$days} days"));

        $this->assertSame($expected, SawCalculatorService::calculateLeadTimeScore($pakai, $submit));
    }
}
