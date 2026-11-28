@extends(Auth::user()->hasAdminPanel() ? 'layouts.admin' : 'layouts.guru')
@section('title', 'Notifikasi')
@section('page-title', 'Notifikasi')
@section('page-subtitle', 'Perubahan status tiket Anda oleh sistem atau pihak lain')

@section('content')
<div class="max-w-3xl space-y-4">
    @if(Auth::user()->unreadNotifications()->exists())
    <form method="POST" action="{{ route('notifications.read-all') }}" class="flex justify-end">
        @csrf
        <button type="submit" class="btn-secondary text-xs">Tandai semua sudah dibaca</button>
    </form>
    @endif

    <div class="card">
        <div class="divide-y divide-slate-100">
            @forelse($notifications as $n)
            <a href="{{ route('notifications.read', $n->id) }}" class="block px-4 py-3 hover:bg-slate-50/80 transition-colors {{ $n->read_at ? '' : 'bg-brand-50/40' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs {{ $n->read_at ? 'text-slate-600' : 'font-bold text-slate-800' }}">{{ $n->data['summary'] ?? 'Status tiket berubah.' }}</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            {{ $n->data['asset'] ?? '' }}
                            @if(!empty($n->data['tgl_pakai'])) · {{ \Carbon\Carbon::parse($n->data['tgl_pakai'])->format('d M Y') }} @endif
                            · {{ $n->created_at->diffForHumans() }}
                        </p>
                        @if(!empty($n->data['reason']))
                        <p class="text-[11px] text-slate-500 mt-1">Alasan: {{ $n->data['reason'] }}</p>
                        @endif
                    </div>
                    @if(!empty($n->data['status']))
                    <span class="badge-{{ $n->data['status'] }} flex-shrink-0">{{ ucfirst($n->data['status']) }}</span>
                    @endif
                </div>
            </a>
            @empty
            <div class="px-4 py-10 text-center text-slate-400 text-xs">Belum ada notifikasi</div>
            @endforelse
        </div>
        @if($notifications->hasPages())
        <div class="px-4 py-3 border-t border-slate-100">{{ $notifications->links() }}</div>
        @endif
    </div>
</div>
@endsection
