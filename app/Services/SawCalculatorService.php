<?php

namespace App\Services;

use App\Models\Peminjaman;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * SawCalculatorService
 *
 * Implements the Simple Additive Weighting (SAW) algorithm to resolve
 * scheduling conflicts for the MBS Facility Booking System.
 *
 * ┌─────────────────────────────────────────────────────────────────┐
 * │  SAW CRITERIA DEFINITION                                        │
 * ├────────┬──────────┬─────────────────────────────────────────────┤
 * │ Code   │ Type     │ Description                                 │
 * ├────────┼──────────┼─────────────────────────────────────────────┤
 * │ C1     │ Benefit  │ Jabatan/Role Weight (Kepsek=4..Staf=2)      │
 * │ C2     │ Benefit  │ Urgensi (Ujian=4..Ekskul=1)                 │
 * │ C3     │ Benefit  │ Lead Time score (H-7+=3, H-3..H-6=2, <H-3=1)│
 * └────────┴──────────┴─────────────────────────────────────────────┘
 *
 * Catatan C3: lead_time_score sudah dikodekan "makin awal diajukan = makin
 * besar", sehingga kriteria ini bertipe BENEFIT. (Sebelumnya bertipe cost,
 * yang membuat pengaju paling awal justru mendapat nilai terendah.)
 *
 * SAW Steps:
 * 1. Build the decision matrix from conflicting requests.
 * 2. Normalize each criterion:
 *    - Benefit: value / max(column)
 *    - Cost:    min(column) / value
 * 3. Calculate weighted score: Σ (normalized_value × weight)
 * 4. Rank alternatives by final score (highest wins, ties → earliest request).
 *
 * Conflict scope: keputusan selalu dibuat untuk SATU tiket baru terhadap
 * tiket-tiket aktif yang beririsan dengannya. Tiket lama yang tidak saling
 * beririsan satu sama lain tidak pernah saling menolak.
 */
class SawCalculatorService
{
    /**
     * Default criterion weights (must sum to 1.0 for proper SAW).
     * Admin dapat menimpanya lewat halaman Pengaturan SAW (tabel settings,
     * key `saw_weights`); lihat currentWeights().
     */
    protected const WEIGHTS = [
        'C1' => 0.40, // Jabatan / Role
        'C2' => 0.35, // Urgensi
        'C3' => 0.25, // Lead Time (Benefit – higher score = submitted earlier)
    ];

    /**
     * Criterion types: 'benefit' = higher is better, 'cost' = lower is better.
     */
    protected const TYPES = [
        'C1' => 'benefit',
        'C2' => 'benefit',
        'C3' => 'benefit',
    ];

    /**
     * Resolve the outcome of a newly submitted (pending) booking.
     *
     * Candidates = the new booking + every active booking whose time range
     * overlaps the NEW booking. Every candidate therefore clashes with the
     * new booking, but not necessarily with each other, so:
     *
     * - No other candidate          → the new booking is approved.
     * - New booking is a veto type  → it is approved, all candidates rejected.
     * - A candidate holds a veto    → only the new booking is rejected.
     * - Otherwise SAW ranks all candidates:
     *     · new booking wins  → approved; every candidate (all clash with it) rejected.
     *     · new booking loses → only the new booking is rejected; existing
     *                           bookings keep their status.
     */
    public const SETTING_KEY = 'saw_weights';

    /**
     * @return Collection<int, Peminjaman>  Tiket LAIN yang ditolak karena
     *                                      tergeser tiket baru (untuk notifikasi).
     */
    public function resolveConflictsFor(Peminjaman $new): Collection
    {
        return DB::transaction(function () use ($new) {
            $candidates = Peminjaman::conflictsWith(
                $new->asset_id,
                $new->tgl_pakai->toDateString(),
                $new->jam_mulai,
                $new->jam_selesai
            )
                ->with(['user', 'guarantor'])
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            // Make sure the new booking is part of the candidate set.
            if (! $candidates->contains('id', $new->id)) {
                $candidates->push($new->loadMissing(['user', 'guarantor']));
            }

            $others = $candidates->where('id', '!=', $new->id);

            // ── No real conflict → auto approve ─────────────────────
            if ($others->isEmpty()) {
                if ($new->isPending()) {
                    $new->update(['status' => Peminjaman::STATUS_APPROVED]);
                }
                return collect();
            }

            // ── Hak Veto ─────────────────────────────────────────────
            if ($this->isVetoRequest($new)) {
                $this->approveAndRejectOthers($new, $others, null, fn () => 'Otomatis ditolak: Hak Veto Admin / Kepala Sekolah.');
                Log::info("Hak Veto applied: Peminjaman #{$new->id} approved, conflicting bookings rejected.");
                return $others->values();
            }

            $vetoHolder = $others->first(fn (Peminjaman $p) => $this->isVetoRequest($p));

            if ($vetoHolder) {
                $new->update([
                    'status'          => Peminjaman::STATUS_REJECTED,
                    'saw_final_score' => null,
                    'cancel_reason'   => 'Otomatis ditolak: Hak Veto Admin / Kepala Sekolah.',
                ]);
                Log::info("Hak Veto: Peminjaman #{$new->id} rejected, slot held by #{$vetoHolder->id}.");
                return collect();
            }

            // ── SAW ──────────────────────────────────────────────────
            $scores   = self::scoreMatrix($this->buildDecisionMatrix($candidates), self::currentWeights());
            $winnerId = array_key_first($scores);

            if ($winnerId === $new->id) {
                $this->approveAndRejectOthers(
                    $new,
                    $others,
                    $scores,
                    fn (Peminjaman $p) => "Ditolak oleh SAW: skor akhir {$scores[$p->id]} (kalah dari #{$new->id})."
                );
            } else {
                $new->update([
                    'status'          => Peminjaman::STATUS_REJECTED,
                    'saw_final_score' => $scores[$new->id],
                    'cancel_reason'   => "Ditolak oleh SAW: skor akhir {$scores[$new->id]} (kalah dari #{$winnerId}).",
                ]);
            }

            Log::info("SAW resolved for Peminjaman #{$new->id}: winner #{$winnerId}.", ['scores' => $scores]);

            return $winnerId === $new->id ? $others->values() : collect();
        });
    }

    /**
     * Approve $winner and reject every booking in $others.
     *
     * @param Collection<int, Peminjaman> $others
     * @param array<int, float>|null $scores  SAW scores keyed by ID (null for veto)
     * @param callable(Peminjaman): string $reason
     */
    protected function approveAndRejectOthers(Peminjaman $winner, Collection $others, ?array $scores, callable $reason): void
    {
        $winner->update([
            'status'          => Peminjaman::STATUS_APPROVED,
            'saw_final_score' => $scores[$winner->id] ?? null,
            'cancel_reason'   => null,
        ]);

        $others->each(function (Peminjaman $p) use ($reason, $scores) {
            $p->update([
                'status'          => Peminjaman::STATUS_REJECTED,
                'saw_final_score' => $scores[$p->id] ?? null,
                'cancel_reason'   => $reason($p),
            ]);
        });
    }

    /**
     * A veto request is a direct (non-student) request by Kepsek or Admin.
     */
    protected function isVetoRequest(Peminjaman $p): bool
    {
        return ! $p->is_student_borrower && ($p->user->isKepsek() || $p->user->isAdmin());
    }

    /**
     * Build the raw decision matrix from conflicting peminjaman records.
     *
     * Returns an associative array keyed by peminjaman ID, preserving the
     * collection order (used as the tie-breaker):
     * [
     *   peminjaman_id => ['C1' => jabatan_score, 'C2' => urgensi_score, 'C3' => lead_time_score],
     *   ...
     * ]
     *
     * @param Collection<int, Peminjaman> $conflicts
     * @return array<int, array<string, int>>
     */
    protected function buildDecisionMatrix(Collection $conflicts): array
    {
        $matrix = [];

        foreach ($conflicts as $peminjaman) {
            $matrix[$peminjaman->id] = [
                'C1' => $peminjaman->getEffectiveJabatanScore(), // Jabatan (Benefit)
                'C2' => $peminjaman->urgensi_score,              // Urgensi (Benefit)
                'C3' => $peminjaman->lead_time_score,            // Lead Time (Benefit)
            ];
        }

        return $matrix;
    }

    /**
     * Normalize a decision matrix and return the weighted SAW scores,
     * sorted from highest to lowest. Ties keep the matrix order, so the
     * alternative listed first (the earliest request) wins a tie.
     *
     * @param array<int, array<string, int|float>> $matrix
     * @param array<string, float>|null $weights  null = bobot default
     * @return array<int, float>
     */
    public static function scoreMatrix(array $matrix, ?array $weights = null): array
    {
        return self::calculateWeightedScores(self::normalizeMatrix($matrix), $weights ?? self::WEIGHTS);
    }

    /**
     * Normalize the decision matrix using SAW normalization rules.
     *
     * For BENEFIT criteria: r_ij = x_ij / max(x_j)
     * For COST criteria:    r_ij = min(x_j) / x_ij
     *
     * @param array<int, array<string, int|float>> $matrix
     * @param array<string, string> $types  benefit|cost per kriteria
     * @return array<int, array<string, float>>
     */
    protected static function normalizeMatrix(array $matrix, array $types = self::TYPES): array
    {
        if (empty($matrix)) {
            return [];
        }

        $criteria = array_keys($types); // ['C1', 'C2', 'C3']

        // Calculate max and min for each criterion column
        $columnStats = [];
        foreach ($criteria as $c) {
            $values = array_column($matrix, $c);
            $columnStats[$c] = [
                'max' => max($values),
                'min' => min($values),
            ];
        }

        // Normalize each cell
        $normalized = [];
        foreach ($matrix as $id => $row) {
            foreach ($criteria as $c) {
                $value = $row[$c];
                $max   = $columnStats[$c]['max'];
                $min   = $columnStats[$c]['min'];

                if ($types[$c] === 'benefit') {
                    // Benefit: r_ij = x_ij / max(x_j) — guard against division by zero
                    $normalized[$id][$c] = $max > 0 ? $value / $max : 0;
                } else {
                    // Cost: r_ij = min(x_j) / x_ij — guard against division by zero
                    $normalized[$id][$c] = $value > 0 ? $min / $value : 0;
                }
            }
        }

        return $normalized;
    }

    /**
     * Calculate the final weighted score for each alternative.
     *
     * Formula: V_i = Σ (w_j × r_ij)
     *
     * @param array<int, array<string, float>> $normalized
     * @param array<string, float> $weights
     * @return array<int, float>  Keyed by peminjaman ID, sorted descending by score (stable)
     */
    protected static function calculateWeightedScores(array $normalized, array $weights): array
    {
        $scores = [];

        foreach ($normalized as $id => $row) {
            $score = 0;
            foreach ($weights as $c => $weight) {
                $score += $weight * ($row[$c] ?? 0);
            }
            $scores[$id] = round($score, 4);
        }

        // Sort by score descending; PHP 8 sorting is stable, so ties keep input order.
        arsort($scores);

        return $scores;
    }

    /**
     * Calculate the lead time score based on how many days in advance
     * the request was submitted relative to the usage date.
     *
     * @param string $tglPakai     The usage date (Y-m-d)
     * @param string|null $tglSubmit  The submission date (Y-m-d), defaults to today
     * @return int  Lead time score: H-7+=3, H-3 to H-6=2, <H-3=1
     */
    public static function calculateLeadTimeScore(string $tglPakai, ?string $tglSubmit = null): int
    {
        $submit  = $tglSubmit ? \Carbon\Carbon::parse($tglSubmit) : now();
        $pakai   = \Carbon\Carbon::parse($tglPakai);
        $dayDiff = (int) $submit->startOfDay()->diffInDays($pakai->startOfDay(), false);

        if ($dayDiff >= 7) {
            return Peminjaman::LEAD_TIME_H7;    // 3 — submitted ≥ 7 days early
        }

        if ($dayDiff >= 3) {
            return Peminjaman::LEAD_TIME_H3;    // 2 — submitted 3-6 days early
        }

        return Peminjaman::LEAD_TIME_HARIH;     // 1 — submitted same day or < 3 days
    }

    /**
     * Bobot default SAW (tanpa konfigurasi admin).
     *
     * @return array<string, float>
     */
    public static function getWeights(): array
    {
        return self::WEIGHTS;
    }

    /**
     * Bobot yang berlaku: hasil konfigurasi admin bila ada & valid,
     * selain itu bobot default.
     *
     * @return array<string, float>
     */
    public static function currentWeights(): array
    {
        $saved = Setting::getValue(self::SETTING_KEY);

        if (! is_array($saved) || array_diff(array_keys(self::WEIGHTS), array_keys($saved))) {
            return self::WEIGHTS;
        }

        $weights = [];
        foreach (array_keys(self::WEIGHTS) as $c) {
            $weights[$c] = (float) $saved[$c];
        }

        return abs(array_sum($weights) - 1.0) < 0.001 ? $weights : self::WEIGHTS;
    }

    /**
     * Get the criteria type definitions.
     *
     * @return array<string, string>
     */
    public static function getCriteriaTypes(): array
    {
        return self::TYPES;
    }
}
