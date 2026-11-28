<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Jejak audit aplikasi (waktu, pelaku, tindakan, objek).
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string $description
 * @property string|null $ip_address
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property-read User|null $user
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const LABELS = [
        'auth.login'              => 'Login berhasil',
        'auth.gagal'              => 'Login gagal',
        'peminjaman.dibuat'       => 'Tiket diajukan',
        'peminjaman.ditolak'      => 'Tiket ditolak sistem',
        'peminjaman.tergeser'     => 'Tiket tergeser',
        'peminjaman.dibatalkan'   => 'Tiket dibatalkan',
        'aset.dibuat'             => 'Aset ditambahkan',
        'aset.diubah'             => 'Aset diubah',
        'aset.dihapus'            => 'Aset dihapus',
        'pengguna.dibuat'         => 'Pengguna ditambahkan',
        'pengguna.diubah'         => 'Pengguna diubah',
        'pengguna.dinonaktifkan'  => 'Pengguna dinonaktifkan',
        'pengguna.dianonimkan'    => 'Data pribadi pengguna dihapus',
        'pengguna.password'       => 'Password diganti',
        'saw.bobot'               => 'Bobot SAW diubah',
    ];

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description', 'ip_address'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    /**
     * Catat satu aktivitas. Kegagalan pencatatan tidak boleh menggagalkan proses utama.
     */
    public static function record(string $action, string $description, ?Model $subject = null, ?int $userId = null): void
    {
        try {
            static::create([
                'user_id'      => $userId ?? Auth::id(),
                'action'       => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id'   => $subject?->getKey(),
                'description'  => $description,
                'ip_address'   => request()->ip(),
            ]);
        } catch (Throwable $e) {
            Log::warning("Gagal mencatat jejak audit {$action}: {$e->getMessage()}");
        }
    }
}
