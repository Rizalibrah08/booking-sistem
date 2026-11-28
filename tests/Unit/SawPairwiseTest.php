<?php

namespace Tests\Unit;

use App\Services\SawCalculatorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Pengujian kombinatorial pairwise (P2) atas input SAW.
 *
 * Faktor: C1 jabatan {2,3,4}, C2 urgensi {1,2,3,4}, C3 lead time {1,2,3} = 36 kombinasi penuh.
 * Himpunan all-pairs di bawah (12 baris) mencakup setiap pasangan nilai C1×C2, C1×C3, dan C2×C3.
 * Setiap baris menjadi tiket A yang diadu dengan tiket B tetap (3, 2, 2), lalu diperiksa dua sifat:
 * dominasi dan monotonisitas.
 */
class SawPairwiseTest extends TestCase
{
    private const OPPONENT = ['C1' => 3, 'C2' => 2, 'C3' => 2];
    private const MAX = ['C1' => 4, 'C2' => 4, 'C3' => 3];

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function pairwise(): array
    {
        $rows = [
            [2, 1, 1], [3, 1, 2], [4, 1, 3],
            [2, 2, 2], [3, 2, 3], [4, 2, 1],
            [2, 3, 3], [3, 3, 1], [4, 3, 2],
            [2, 4, 1], [3, 4, 2], [4, 4, 3],
        ];
        $out = [];
        foreach ($rows as [$c1, $c2, $c3]) {
            $out["A=({$c1},{$c2},{$c3})"] = [$c1, $c2, $c3];
        }

        return $out;
    }

    public function test_pairwise_set_covers_all_pairs(): void
    {
        $rows = array_values(self::pairwise());
        $levels = [[2, 3, 4], [1, 2, 3, 4], [1, 2, 3]];
        foreach ([[0, 1], [0, 2], [1, 2]] as [$i, $j]) {
            foreach ($levels[$i] as $a) {
                foreach ($levels[$j] as $b) {
                    $found = array_filter($rows, fn ($r) => $r[$i] === $a && $r[$j] === $b);
                    $this->assertNotEmpty($found, "Pasangan faktor {$i}={$a}, {$j}={$b} belum tercakup");
                }
            }
        }
    }

    /**
     * @param array<string, int> $a
     */
    private function aWins(array $a): bool
    {
        $scores = SawCalculatorService::scoreMatrix([1 => $a, 2 => self::OPPONENT]);

        return array_key_first($scores) === 1;
    }

    #[DataProvider('pairwise')]
    public function test_dominance(int $c1, int $c2, int $c3): void
    {
        $a = ['C1' => $c1, 'C2' => $c2, 'C3' => $c3];
        $dominates = $c1 >= 3 && $c2 >= 2 && $c3 >= 2 && $a !== self::OPPONENT;
        $dominated = $c1 <= 3 && $c2 <= 2 && $c3 <= 2 && $a !== self::OPPONENT;

        if ($dominates) {
            $this->assertTrue($this->aWins($a), 'Alternatif yang mendominasi harus menang');
        } elseif ($dominated) {
            $this->assertFalse($this->aWins($a), 'Alternatif yang didominasi harus kalah');
        } else {
            $this->addToAssertionCount(1); // tidak ada dominasi: tidak ada klaim
        }
    }

    #[DataProvider('pairwise')]
    public function test_monotonicity(int $c1, int $c2, int $c3): void
    {
        $a = ['C1' => $c1, 'C2' => $c2, 'C3' => $c3];
        if (! $this->aWins($a)) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->assertTrue($this->aWins($a));
        foreach (['C1', 'C2', 'C3'] as $k) {
            if ($a[$k] < self::MAX[$k]) {
                $better = $a;
                $better[$k]++;
                $this->assertTrue($this->aWins($better), "Menaikkan {$k} membuat pemenang menjadi kalah");
            }
        }
    }
}
