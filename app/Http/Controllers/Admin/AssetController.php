<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Models\ActivityLog;
use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AssetController extends Controller
{
    /**
     * Daftar semua aset.
     */
    public function index(): View
    {
        $assets = Asset::withCount('peminjamans')
            ->latest()
            ->paginate(15);

        return view('admin.assets.index', compact('assets'));
    }

    /**
     * Form tambah aset baru.
     */
    public function create(): View
    {
        return view('admin.assets.create');
    }

    /**
     * Simpan aset baru.
     */
    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_restricted_for_student'] = $request->boolean('is_restricted_for_student');

        $asset = Asset::create($data);
        ActivityLog::record('aset.dibuat', "Aset #{$asset->id} ({$asset->nama_aset}) ditambahkan.", $asset);

        return redirect()
            ->route('admin.assets.index')
            ->with('success', 'Aset berhasil ditambahkan.');
    }

    /**
     * Form edit aset.
     */
    public function edit(Asset $asset): View
    {
        return view('admin.assets.edit', compact('asset'));
    }

    /**
     * Update aset.
     */
    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $data = $request->validated();
        $data['is_restricted_for_student'] = $request->boolean('is_restricted_for_student');

        $asset->update($data);
        ActivityLog::record('aset.diubah', "Aset #{$asset->id} diubah; status {$asset->status}.", $asset);

        return redirect()
            ->route('admin.assets.index')
            ->with('success', 'Aset berhasil diperbarui.');
    }

    /**
     * Hapus aset (soft delete; riwayat peminjaman tetap tersimpan).
     * Ditolak bila aset masih punya jadwal aktif hari ini atau ke depan.
     */
    public function destroy(Asset $asset): RedirectResponse
    {
        $activeUpcoming = $asset->peminjamans()
            ->active()
            ->whereDate('tgl_pakai', '>=', now()->toDateString())
            ->count();

        if ($activeUpcoming > 0) {
            return redirect()
                ->route('admin.assets.index')
                ->with('error', "Aset \"{$asset->nama_aset}\" masih memiliki {$activeUpcoming} jadwal aktif. Batalkan jadwal tersebut atau ubah status aset menjadi maintenance.");
        }

        $asset->delete();
        ActivityLog::record('aset.dihapus', "Aset #{$asset->id} ({$asset->nama_aset}) dihapus (soft delete).", $asset);

        return redirect()
            ->route('admin.assets.index')
            ->with('success', 'Aset berhasil dihapus.');
    }
}
