@extends('layouts.admin')
@section('title', 'Jejak Audit')
@section('page-title', 'Jejak Audit')
@section('page-subtitle', 'Catatan siapa melakukan apa dan kapan, untuk peninjauan berkala')

@section('content')
<div class="space-y-4">
    <div class="card">
        <div class="card-body !py-3">
            <form method="GET" action="{{ route('admin.audit.index') }}" class="flex flex-wrap items-end gap-2.5">
                <div class="min-w-[180px]">
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Tindakan</label>
                    <select name="action" class="form-select !py-1.5 text-xs mt-1">
                        <option value="">Semua</option>
                        @foreach($actions as $key => $label)
                        <option value="{{ $key }}" {{ request('action') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Dari</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-input !py-1.5 text-xs mt-1">
                </div>
                <div>
                    <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sampai</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-input !py-1.5 text-xs mt-1">
                </div>
                <button type="submit" class="btn-primary !py-1.5 text-xs">Filter</button>
                <a href="{{ route('admin.audit.index') }}" class="btn-secondary !py-1.5 text-xs">Reset</a>
            </form>
        </div>
    </div>

    <p class="text-xs text-slate-500">Total <strong>{{ $logs->total() }}</strong> catatan</p>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr><th>Waktu</th><th>Pelaku</th><th>Tindakan</th><th>Keterangan</th><th>IP</th></tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-[11px]">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="text-xs">
                            @if($log->user)
                                <span class="font-semibold text-slate-700">{{ $log->user->name }}</span>
                                <span class="block text-[10px] text-slate-400 capitalize">{{ $log->user->role }}</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="text-xs font-semibold whitespace-nowrap">{{ $log->label() }}</td>
                        <td class="text-xs">{{ $log->description }}</td>
                        <td class="text-[11px] text-slate-400 whitespace-nowrap">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-8 text-slate-400 text-xs">Belum ada catatan aktivitas</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
