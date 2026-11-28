@extends('layouts.admin')
@section('title', 'Pengaturan SAW')
@section('page-title', 'Pengaturan Bobot SAW')
@section('page-subtitle', 'Atur seberapa besar pengaruh tiap kriteria saat jadwal bentrok')

@section('content')
@php
    $labels = [
        'C1' => ['Jabatan', 'Kepsek 4 · Guru 3 · Staf 2'],
        'C2' => ['Urgensi Kegiatan', 'Ujian 4 · KBM 3 · Rapat 2 · Ekskul 1'],
        'C3' => ['Lead Time', 'H-7 atau lebih 3 · H-3 s.d. H-6 2 · kurang dari H-3 1'],
    ];
@endphp
<div class="max-w-xl space-y-4">
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.settings.saw.update') }}" class="space-y-4">
                @csrf @method('PUT')
                @foreach($labels as $code => [$name, $scale])
                <div class="grid grid-cols-[1fr_110px] gap-3 items-start">
                    <div>
                        <label for="{{ $code }}" class="form-label">{{ $code }} · {{ $name }} <span class="text-[10px] font-medium text-slate-400 capitalize">({{ $types[$code] }})</span></label>
                        <p class="text-[11px] text-slate-500">{{ $scale }}</p>
                        <p class="text-[10px] text-slate-400 mt-0.5">Default: {{ number_format($defaults[$code], 2, ',', '') }}</p>
                    </div>
                    <div>
                        <input type="number" id="{{ $code }}" name="{{ $code }}" step="0.01" min="0" max="1" value="{{ old($code, $weights[$code]) }}" class="form-input text-right" required data-weight>
                        @error($code)<p class="text-rose-500 text-[11px] mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                @endforeach

                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg border border-slate-200/60">
                    <span class="text-xs font-semibold text-slate-600">Total bobot (harus 1,00)</span>
                    <span id="weight-total" class="text-sm font-extrabold text-slate-800">—</span>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary">Simpan Bobot</button>
                </div>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.saw.reset') }}" onsubmit="return confirm('Kembalikan bobot ke nilai default?')">
        @csrf @method('DELETE')
        <button type="submit" class="btn-secondary text-xs">Kembalikan ke Default</button>
    </form>

    <p class="text-[11px] text-slate-400">Perubahan hanya berlaku untuk pengajuan berikutnya; skor tiket lama tidak dihitung ulang.</p>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const inputs = document.querySelectorAll('[data-weight]');
        const total = document.getElementById('weight-total');
        const update = () => {
            const sum = Array.from(inputs).reduce((s, i) => s + (parseFloat(i.value) || 0), 0);
            total.textContent = sum.toFixed(2).replace('.', ',');
            total.className = 'text-sm font-extrabold ' + (Math.abs(sum - 1) < 0.001 ? 'text-emerald-600' : 'text-rose-600');
        };
        inputs.forEach(i => i.addEventListener('input', update));
        update();
    })();
</script>
@endpush
