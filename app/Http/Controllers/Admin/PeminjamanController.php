<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeminjamanRequest;
use App\Models\Asset;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PeminjamanController extends Controller
{
    public function __construct(
        protected BookingService $bookings
    ) {}

    /**
     * Daftar semua peminjaman (dengan filter).
     */
    public function index(Request $request): View
    {
        $peminjamans = $this->filteredQuery($request)
            ->with(['user', 'asset', 'guarantor'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $assets = Asset::withTrashed()->orderBy('nama_aset')->get();

        return view('admin.peminjamans.index', compact('peminjamans', 'assets'));
    }

    /**
     * Ekspor laporan peminjaman (CSV, dapat dibuka di Excel) sesuai filter aktif.
     */
    public function export(Request $request): StreamedResponse
    {
        $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $query = $this->filteredQuery($request)
            ->with(['user', 'asset', 'guarantor'])
            ->orderBy('tgl_pakai')
            ->orderBy('jam_mulai');

        $filename = 'laporan-peminjaman-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8

            fputcsv($out, [
                'Tiket', 'Tanggal Pakai', 'Jam Mulai', 'Jam Selesai', 'Aset', 'Kategori',
                'Peminjam', 'Peran', 'Siswa', 'Guru Penanggung Jawab', 'Tujuan', 'Urgensi',
                'Lead Time', 'Skor SAW', 'Status', 'Alasan', 'Diajukan',
            ], ';');

            $query->chunk(500, function (\Illuminate\Support\Collection $rows) use ($out) {
                /** @var \Illuminate\Support\Collection<int, Peminjaman> $rows */
                foreach ($rows as $p) {
                    fputcsv($out, [
                        $p->ticketCode(),
                        $p->tgl_pakai->format('Y-m-d'),
                        substr($p->jam_mulai, 0, 5),
                        substr($p->jam_selesai, 0, 5),
                        $p->asset->nama_aset,
                        $p->asset->kategori,
                        $p->user->name,
                        $p->user->role,
                        $p->is_student_borrower ? $p->nama_siswa : '',
                        $p->guarantor?->name,
                        $p->tujuan,
                        $p->getUrgensiLabel(),
                        $p->lead_time_score,
                        $p->saw_final_score !== null ? number_format($p->saw_final_score, 4, ',', '') : '',
                        $p->status,
                        $p->cancel_reason,
                        $p->created_at?->format('Y-m-d H:i'),
                    ], ';');
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Filter bersama untuk daftar & ekspor.
     *
     * @return Builder<Peminjaman>
     */
    protected function filteredQuery(Request $request): Builder
    {
        $query = Peminjaman::query();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('tgl_pakai')) {
            $query->whereDate('tgl_pakai', $request->input('tgl_pakai'));
        }

        if ($request->filled('dari')) {
            $query->whereDate('tgl_pakai', '>=', $request->input('dari'));
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tgl_pakai', '<=', $request->input('sampai'));
        }

        if ($request->filled('asset_id')) {
            $query->where('asset_id', $request->input('asset_id'));
        }

        return $query;
    }

    /**
     * Form buat peminjaman baru (termasuk untuk siswa).
     */
    public function create(): View
    {
        $assets = Asset::where('status', Asset::STATUS_TERSEDIA)->orderBy('nama_aset')->get();
        $gurus  = User::where('role', User::ROLE_GURU)->orderBy('name')->get();

        return view('admin.peminjamans.create', compact('assets', 'gurus'));
    }

    /**
     * Simpan peminjaman baru, lalu putuskan lewat Hak Veto / SAW.
     */
    public function store(StorePeminjamanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_student_borrower'] = $request->boolean('is_student_borrower');

        $result = $this->bookings->submit($data, Auth::user());
        [$type, $message] = BookingService::flashFor($result);

        return redirect()
            ->route('admin.peminjamans.show', $result['peminjaman'])
            ->with($type, $message);
    }

    /**
     * Detail peminjaman + hasil SAW.
     */
    public function show(Peminjaman $peminjaman): View
    {
        $peminjaman->load(['user', 'asset', 'guarantor']);

        // Cari peminjaman lain yang konflik untuk menampilkan perbandingan SAW
        $conflicts = Peminjaman::conflictsWith(
            $peminjaman->asset_id,
            $peminjaman->tgl_pakai->toDateString(),
            $peminjaman->jam_mulai,
            $peminjaman->jam_selesai
        )
        ->with(['user', 'guarantor'])
        ->where('id', '!=', $peminjaman->id)
        ->get();

        return view('admin.peminjamans.show', compact('peminjaman', 'conflicts'));
    }

    /**
     * Force cancel peminjaman (hanya pending/approved).
     */
    public function cancel(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        if (! $this->bookings->cancel($peminjaman, Auth::user(), $request->input('cancel_reason'))) {
            return back()->with('error', 'Status peminjaman saat ini tidak dapat dibatalkan.');
        }

        return redirect()
            ->route('admin.peminjamans.index')
            ->with('success', 'Peminjaman berhasil dibatalkan.');
    }
}
