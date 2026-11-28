<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\SawCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengaturan bobot kriteria SAW (khusus Admin).
 */
class SawSettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.saw', [
            'weights'  => SawCalculatorService::currentWeights(),
            'defaults' => SawCalculatorService::getWeights(),
            'types'    => SawCalculatorService::getCriteriaTypes(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rule = ['required', 'numeric', 'min:0', 'max:1'];

        $data = $request->validate([
            'C1' => $rule,
            'C2' => $rule,
            'C3' => $rule,
        ], [
            '*.required' => 'Bobot wajib diisi.',
            '*.numeric'  => 'Bobot harus berupa angka.',
            '*.min'      => 'Bobot minimal 0.',
            '*.max'      => 'Bobot maksimal 1.',
        ]);

        $weights = array_map('floatval', $data);

        if (abs(array_sum($weights) - 1.0) >= 0.001) {
            return back()->withInput()->with('error', 'Total bobot harus tepat 1,00 (saat ini ' . number_format(array_sum($weights), 2, ',', '') . ').');
        }

        Setting::setValue(SawCalculatorService::SETTING_KEY, $weights);
        ActivityLog::record('saw.bobot', 'Bobot SAW diubah menjadi C1 ' . $weights['C1'] . ', C2 ' . $weights['C2'] . ', C3 ' . $weights['C3'] . '.');

        return redirect()->route('admin.settings.saw.edit')->with('success', 'Bobot SAW berhasil disimpan. Berlaku untuk pengajuan berikutnya.');
    }

    public function reset(): RedirectResponse
    {
        Setting::whereKey(SawCalculatorService::SETTING_KEY)->delete();
        ActivityLog::record('saw.bobot', 'Bobot SAW dikembalikan ke default.');

        return redirect()->route('admin.settings.saw.edit')->with('success', 'Bobot SAW dikembalikan ke nilai default.');
    }
}
