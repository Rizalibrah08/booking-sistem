<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use App\Notifications\PeminjamanStatusChanged;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Satu pintu untuk membuat dan membatalkan tiket peminjaman, dipakai oleh
 * controller Admin dan Guru/Staf.
 *
 * - Pembuatan tiket + resolusi konflik berjalan dalam satu transaksi dengan
 *   row lock pada aset, sehingga dua pengajuan bersamaan untuk aset yang sama
 *   diproses berurutan dan tidak bisa sama-sama disetujui.
 * - Pemilik tiket yang tergeser (SAW / Hak Veto) atau dibatalkan pihak lain
 *   menerima notifikasi.
 */
class BookingService
{
    public function __construct(
        protected SawCalculatorService $saw
    ) {}

    /**
     * Buat tiket dan langsung putuskan statusnya.
     *
     * @param array<string, mixed> $data  Data tervalidasi dari StorePeminjamanRequest
     * @return array{peminjaman: Peminjaman, conflicts: int, displaced: Collection<int, Peminjaman>}
     */
    public function submit(array $data, User $actor): array
    {
        $data['user_id']             = $actor->id;
        $data['lead_time_score']     = SawCalculatorService::calculateLeadTimeScore($data['tgl_pakai']);
        $data['is_student_borrower'] = (bool) ($data['is_student_borrower'] ?? false);
        $data['status']              = Peminjaman::STATUS_PENDING;

        if (! $data['is_student_borrower']) {
            $data['nama_siswa']   = null;
            $data['guarantor_id'] = null;
        }

        $result = DB::transaction(function () use ($data) {
            // Serialisasi semua pengajuan untuk aset yang sama.
            Asset::whereKey($data['asset_id'])->lockForUpdate()->first();

            $peminjaman = Peminjaman::create($data);

            $conflicts = Peminjaman::conflictsWith(
                $peminjaman->asset_id,
                $peminjaman->tgl_pakai->toDateString(),
                $peminjaman->jam_mulai,
                $peminjaman->jam_selesai
            )->where('id', '!=', $peminjaman->id)->count();

            $displaced = $this->saw->resolveConflictsFor($peminjaman);

            return [
                'peminjaman' => $peminjaman->refresh(),
                'conflicts'  => $conflicts,
                'displaced'  => $displaced,
            ];
        });

        $winner = $result['peminjaman'];
        $score  = $winner->saw_final_score !== null ? ' skor SAW ' . number_format($winner->saw_final_score, 4) : '';

        ActivityLog::record(
            $winner->status === Peminjaman::STATUS_REJECTED ? 'peminjaman.ditolak' : 'peminjaman.dibuat',
            "Tiket {$winner->ticketCode()} diajukan untuk aset #{$winner->asset_id} tanggal {$winner->tgl_pakai->toDateString()}; "
                . "{$result['conflicts']} konflik; status {$winner->status}{$score}.",
            $winner,
            $actor->id
        );

        foreach ($result['displaced'] as $loser) {
            ActivityLog::record(
                'peminjaman.tergeser',
                "Tiket {$loser->ticketCode()} ditolak karena tergeser tiket {$winner->ticketCode()}.",
                $loser,
                $actor->id
            );

            $this->notifyOwner(
                $loser->refresh(),
                $actor,
                "Tiket {$loser->ticketCode()} Anda ditolak karena jadwalnya diambil oleh tiket {$winner->ticketCode()} dengan prioritas lebih tinggi."
            );
        }

        return $result;
    }

    /**
     * Ubah hasil submit() menjadi flash message [tipe, pesan] untuk UI.
     *
     * @param array{peminjaman: Peminjaman, conflicts: int, displaced: Collection<int, Peminjaman>} $result
     * @return array{0: string, 1: string}
     */
    public static function flashFor(array $result): array
    {
        $p         = $result['peminjaman'];
        $conflicts = $result['conflicts'];
        $displaced = $result['displaced']->count();
        $score     = $p->saw_final_score !== null ? number_format($p->saw_final_score, 4) : null;

        if ($p->status === Peminjaman::STATUS_REJECTED) {
            if (str_contains((string) $p->cancel_reason, 'Hak Veto')) {
                return ['error', 'Peminjaman otomatis ditolak karena jadwal bentrok dengan agenda Kepala Sekolah/Admin (Hak Veto).'];
            }

            return ['error', "Terdeteksi {$conflicts} konflik jadwal. Peminjaman ditolak karena kalah prioritas (SAW). Skor: {$score}"];
        }

        if ($conflicts === 0) {
            return ['success', 'Peminjaman berhasil diajukan dan disetujui (tidak ada konflik jadwal).'];
        }

        if ($score === null) {
            return ['success', "Peminjaman langsung disetujui (Hak Veto). {$displaced} tiket yang bentrok ditolak dan pemiliknya diberi tahu."];
        }

        return ['info', "Terdeteksi {$conflicts} konflik jadwal. Peminjaman disetujui karena menang prioritas (SAW). Skor: {$score}. {$displaced} tiket yang kalah ditolak dan pemiliknya diberi tahu."];
    }

    /**
     * Batalkan tiket. Mengembalikan false bila status tiket tidak bisa dibatalkan.
     */
    public function cancel(Peminjaman $peminjaman, User $actor, string $reason): bool
    {
        if (! $peminjaman->isCancelable()) {
            return false;
        }

        $byOwner = $peminjaman->user_id === $actor->id;

        $peminjaman->update([
            'status'        => Peminjaman::STATUS_CANCELED,
            'cancel_reason' => ($byOwner ? 'Dibatalkan oleh peminjam: ' : "Dibatalkan oleh {$actor->name}: ") . $reason,
        ]);

        ActivityLog::record(
            'peminjaman.dibatalkan',
            "Tiket {$peminjaman->ticketCode()} dibatalkan " . ($byOwner ? 'oleh peminjam.' : 'oleh pihak lain (pemilik dinotifikasi).'),
            $peminjaman,
            $actor->id
        );

        $this->notifyOwner(
            $peminjaman,
            $actor,
            "Tiket {$peminjaman->ticketCode()} Anda dibatalkan oleh {$actor->name}."
        );

        return true;
    }

    /**
     * Kirim notifikasi ke pemilik tiket, kecuali pemiliknya sendiri yang bertindak.
     */
    protected function notifyOwner(Peminjaman $peminjaman, User $actor, string $summary): void
    {
        $owner = $peminjaman->user;

        if ($owner->id === $actor->id || $owner->trashed()) {
            return;
        }

        try {
            $owner->notify(new PeminjamanStatusChanged($peminjaman->loadMissing('asset'), $summary));
        } catch (Throwable $e) {
            // Gagal kirim email tidak boleh menggagalkan keputusan peminjaman.
            Log::warning("Notifikasi tiket #{$peminjaman->id} gagal dikirim: {$e->getMessage()}");
        }
    }
}
