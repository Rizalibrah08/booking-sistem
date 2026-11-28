<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePeminjamanRequest;
use App\Models\Asset;
use App\Models\Peminjaman;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function __construct(
        protected BookingService $bookings
    ) {}

    /**
     * Daftar peminjaman milik user yang login.
     */
    public function index(): View
    {
        $peminjamans = Peminjaman::with('asset')
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(15);

        return view('guru.peminjamans.index', compact('peminjamans'));
    }

    /**
     * Form ajukan peminjaman.
     */
    public function create(): View
    {
        $assets = Asset::where('status', Asset::STATUS_TERSEDIA)->orderBy('nama_aset')->get();

        return view('guru.peminjamans.create', compact('assets'));
    }

    /**
     * Simpan peminjaman guru/staf, lalu putuskan lewat Hak Veto / SAW.
     * Guru/Staf tidak dapat mengajukan atas nama siswa.
     */
    public function store(StorePeminjamanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_student_borrower'] = false;

        $result = $this->bookings->submit($data, Auth::user());
        [$type, $message] = BookingService::flashFor($result);

        return redirect()
            ->route('guru.peminjamans.show', $result['peminjaman'])
            ->with($type, $message);
    }

    /**
     * Detail peminjaman.
     */
    public function show(Peminjaman $peminjaman): View
    {
        $this->ensureOwner($peminjaman);

        $peminjaman->load(['asset', 'guarantor']);

        return view('guru.peminjamans.show', compact('peminjaman'));
    }

    /**
     * Batalkan peminjaman milik sendiri.
     */
    public function cancel(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        $this->ensureOwner($peminjaman);

        if (! $peminjaman->isCancelable()) {
            return back()->with('error', 'Status peminjaman saat ini tidak dapat dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $this->bookings->cancel($peminjaman, Auth::user(), $request->input('cancel_reason'));

        return redirect()
            ->route('guru.peminjamans.show', $peminjaman)
            ->with('success', 'Peminjaman berhasil dibatalkan.');
    }

    protected function ensureOwner(Peminjaman $peminjaman): void
    {
        if ($peminjaman->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke peminjaman ini.');
        }
    }
}
