<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $asset_id
 * @property \Illuminate\Support\Carbon $tgl_pakai
 * @property string $jam_mulai
 * @property string $jam_selesai
 * @property string $tujuan
 * @property bool $is_student_borrower
 * @property string|null $nama_siswa
 * @property int|null $guarantor_id
 * @property int $urgensi_score
 * @property int $lead_time_score
 * @property float|null $saw_final_score
 * @property string $status
 * @property string|null $cancel_reason
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read User $user
 * @property-read Asset $asset
 * @property-read User|null $guarantor
 */
class Peminjaman extends Model
{

    /**
     * Nama tabel secara eksplisit.
     * Laravel otomatis meng-pluralize 'Peminjaman' menjadi 'peminjamen' (aturan Inggris),
     * padahal tabel kita bernama 'peminjamans'.
     */
    protected $table = 'peminjamans';

    // ── Status Constants ────────────────────────────────────────────
    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELED = 'canceled';

    // ── Urgensi Score Constants ──────────────────────────────────────
    public const URGENSI_UJIAN  = 4;
    public const URGENSI_KBM    = 3;
    public const URGENSI_RAPAT  = 2;
    public const URGENSI_EKSKUL = 1;

    public const URGENSI_LABELS = [
        self::URGENSI_UJIAN  => 'Ujian',
        self::URGENSI_KBM    => 'KBM',
        self::URGENSI_RAPAT  => 'Rapat',
        self::URGENSI_EKSKUL => 'Ekskul',
    ];

    // ── Lead Time Score Constants ────────────────────────────────────
    public const LEAD_TIME_H7    = 3; // Diajukan ≥ 7 hari sebelumnya
    public const LEAD_TIME_H3    = 2; // Diajukan 3-6 hari sebelumnya
    public const LEAD_TIME_HARIH = 1; // Diajukan di hari H

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'asset_id',
        'tgl_pakai',
        'jam_mulai',
        'jam_selesai',
        'tujuan',
        'is_student_borrower',
        'nama_siswa',
        'guarantor_id',
        'urgensi_score',
        'lead_time_score',
        'saw_final_score',
        'status',
        'cancel_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_pakai'           => 'date',
            'is_student_borrower' => 'boolean',
            'urgensi_score'       => 'integer',
            'lead_time_score'     => 'integer',
            'saw_final_score'     => 'float',
        ];
    }

    // ── Relationships ───────────────────────────────────────────────

    /**
     * The user who created this booking request.
     */
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * The asset being requested.
     */
    /** @return BelongsTo<Asset, $this> */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id')->withTrashed();
    }

    /**
     * The guarantor teacher (only for student borrowers).
     */
    /** @return BelongsTo<User, $this> */
    public function guarantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guarantor_id')->withTrashed();
    }

    // ── Scopes ──────────────────────────────────────────────────────

    /**
     * Scope: find bookings that conflict with a given schedule.
     *
     * A conflict exists when another booking is for the same asset
     * on the same date AND the time ranges overlap.
     *
     * Overlap condition: existing.jam_mulai < new.jam_selesai
     *               AND  existing.jam_selesai > new.jam_mulai
     */
    /**
     * @param Builder<Peminjaman> $query
     * @return Builder<Peminjaman>
     */
    public function scopeConflictsWith(
        Builder $query,
        int $assetId,
        string $tglPakai,
        string $jamMulai,
        string $jamSelesai
    ): Builder {
        return $query->where('asset_id', $assetId)
                     ->whereDate('tgl_pakai', $tglPakai)
                     ->where('jam_mulai', '<', $jamSelesai)
                     ->where('jam_selesai', '>', $jamMulai)
                     ->whereNotIn('status', [self::STATUS_REJECTED, self::STATUS_CANCELED]);
    }

    /**
     * Scope: only active/relevant bookings (pending or approved).
     */
    /**
     * @param Builder<Peminjaman> $query
     * @return Builder<Peminjaman>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED]);
    }

    // ── Helper Methods ──────────────────────────────────────────────

    /**
     * Get the effective jabatan score for SAW calculation.
     * If this is a student borrower, use the guarantor's score.
     * Otherwise, use the requesting user's score.
     */
    public function getEffectiveJabatanScore(): int
    {
        if ($this->is_student_borrower && $this->guarantor) {
            return $this->guarantor->resolveJabatanScore();
        }

        return $this->user->resolveJabatanScore();
    }

    /**
     * Get the human-readable urgensi label.
     */
    public function getUrgensiLabel(): string
    {
        return self::URGENSI_LABELS[$this->urgensi_score] ?? 'Tidak Diketahui';
    }

    /**
     * Kode tiket untuk tampilan, mis. #TKT-0007.
     */
    public function ticketCode(): string
    {
        return '#TKT-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Label status berbahasa Indonesia.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING  => 'menunggu',
            self::STATUS_APPROVED => 'disetujui',
            self::STATUS_REJECTED => 'ditolak',
            self::STATUS_CANCELED => 'dibatalkan',
            default               => $this->status,
        };
    }

    /**
     * Hanya tiket pending/approved yang masih bisa dibatalkan.
     */
    public function isCancelable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_APPROVED], true);
    }

    /**
     * Check if this booking is still in a decidable state (pending).
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Check if this booking has been approved.
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }
}
