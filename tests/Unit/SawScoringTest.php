<?php

namespace Tests\Unit;

use App\Services\SawCalculatorService;
use PHPUnit\Framework\TestCase;

class SawScoringTest extends TestCase
{
    public function test_lead_time_is_a_benefit_criterion(): void
    {
        $this->assertSame('benefit', SawCalculatorService::getCriteriaTypes()['C3']);
    }

    /**
     * T-01: pengaju yang lebih awal (lead time 3) harus mendapat r_C3 lebih
     * tinggi daripada pengaju mendadak (lead time 1) bila kriteria lain sama.
     */
    public function test_earlier_submission_wins_when_other_criteria_are_equal(): void
    {
        $scores = SawCalculatorService::scoreMatrix([
            1 => ['C1' => 3, 'C2' => 3, 'C3' => 1], // diajukan H-1
            2 => ['C1' => 3, 'C2' => 3, 'C3' => 3], // diajukan H-7
        ]);

        $this->assertSame(2, array_key_first($scores));
        $this->assertEqualsWithDelta(1.0, $scores[2], 0.0001);
        $this->assertEqualsWithDelta(0.8333, $scores[1], 0.0001); // 0.40 + 0.35 + 0.25 × 1/3
    }

    /**
     * Contoh perhitungan README setelah perbaikan C3.
     */
    public function test_readme_example_scores(): void
    {
        $scores = SawCalculatorService::scoreMatrix([
            1 => ['C1' => 3, 'C2' => 4, 'C3' => 3], // Guru Budi, Ujian, H-7
            2 => ['C1' => 2, 'C2' => 2, 'C3' => 1], // Staf Dewi, Rapat, Hari H
        ]);

        $this->assertSame(1, array_key_first($scores));
        $this->assertEqualsWithDelta(1.0, $scores[1], 0.0001);
        $this->assertEqualsWithDelta(0.5250, $scores[2], 0.0001); // 0.40×2/3 + 0.35×0.5 + 0.25×1/3
    }

    public function test_tie_keeps_the_first_listed_alternative(): void
    {
        $scores = SawCalculatorService::scoreMatrix([
            7 => ['C1' => 3, 'C2' => 2, 'C3' => 2],
            3 => ['C1' => 3, 'C2' => 2, 'C3' => 2],
        ]);

        $this->assertSame(7, array_key_first($scores));
    }
}
