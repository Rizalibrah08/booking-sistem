<?php

namespace App\Notifications;

use App\Models\Peminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Dikirim ke pemilik tiket ketika status tiketnya diubah oleh pihak lain:
 * tergeser oleh SAW / Hak Veto, atau dibatalkan oleh Admin/Kepsek.
 */
class PeminjamanStatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        public Peminjaman $peminjaman,
        public string $summary
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->peminjaman;

        return (new MailMessage)
            ->subject("Tiket {$p->ticketCode()} {$p->statusLabel()}")
            ->greeting("Halo {$notifiable->name},")
            ->line($this->summary)
            ->line("Aset: {$p->asset->nama_aset}")
            ->line('Jadwal: ' . $p->tgl_pakai->format('d M Y') . ', ' . substr($p->jam_mulai, 0, 5) . '–' . substr($p->jam_selesai, 0, 5))
            ->line('Alasan: ' . ($p->cancel_reason ?? '-'))
            ->action('Lihat Tiket', $this->ticketUrl($notifiable));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $p = $this->peminjaman;

        return [
            'peminjaman_id' => $p->id,
            'ticket'        => $p->ticketCode(),
            'status'        => $p->status,
            'asset'         => $p->asset->nama_aset,
            'tgl_pakai'     => $p->tgl_pakai->toDateString(),
            'summary'       => $this->summary,
            'reason'        => $p->cancel_reason,
            'url'           => $this->ticketUrl($notifiable),
        ];
    }

    private function ticketUrl(object $notifiable): string
    {
        return $notifiable->hasAdminPanel()
            ? route('admin.peminjamans.show', $this->peminjaman)
            : route('guru.peminjamans.show', $this->peminjaman);
    }
}
