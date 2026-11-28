<?php

namespace Tests\Unit;

use App\Services\SawCalculatorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Data-driven test (P4): kasus uji SAW dibaca dari tests/Unit/data/saw_cases.csv,
 * sehingga kasus baru cukup ditambahkan sebagai baris CSV tanpa mengubah kode test.
 */
class SawDataDrivenTest extends TestCase
{
    /**
     * @return iterable<string, array{array<int, array<string, int>>, ?array<string, float>, int, float, float}>
     */
    public static function sawCases(): iterable
    {
        $file = __DIR__ . '/data/saw_cases.csv';
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (str_starts_with($line, '#')) {
                continue;
            }
            [$name, $matrixSpec, $weightSpec, $winner, $top, $lowest] = str_getcsv($line, ';', '"', '');

            $matrix = [];
            foreach (explode('|', $matrixSpec) as $alt) {
                [$id, $values] = explode(':', $alt);
                [$c1, $c2, $c3] = array_map('intval', explode(',', $values));
                $matrix[(int) $id] = ['C1' => $c1, 'C2' => $c2, 'C3' => $c3];
            }

            $weights = null;
            if ($weightSpec !== '') {
                [$w1, $w2, $w3] = array_map('floatval', explode(',', $weightSpec));
                $weights = ['C1' => $w1, 'C2' => $w2, 'C3' => $w3];
            }

            yield $name => [$matrix, $weights, (int) $winner, (float) $top, (float) $lowest];
        }
    }

    #[DataProvider('sawCases')]
    public function test_saw_case(array $matrix, ?array $weights, int $winner, float $top, float $lowest): void
    {
        $scores = SawCalculatorService::scoreMatrix($matrix, $weights);

        $this->assertSame($winner, array_key_first($scores), 'Pemenang tidak sesuai');
        $this->assertEqualsWithDelta($top, $scores[$winner], 0.0001, 'Skor pemenang tidak sesuai');
        $this->assertEqualsWithDelta($lowest, min($scores), 0.0001, 'Skor terendah tidak sesuai');
    }
}
