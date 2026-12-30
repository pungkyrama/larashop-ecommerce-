<x-layouts.admin title="Notifikasi">
    <x-page-header title="Notifikasi" description="Pesanan baru, pembayaran, retur, dan stok yang perlu diketahui.">
        @if ($hasUnread)
            <x-slot:actions>
                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                    @csrf
                    <button class="btn btn-secondary">Tandai semua dibaca</button>
                </form>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="card overflow-hidden">
        <ul class="divide-y divide-slate-100">
            @forelse ($notifications as $notification)
                <li>
                    <a href="{{ route('admin.notifications.open', $notification->id) }}" @class(['flex gap-3 px-5 py-4 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand', 'bg-brand/5' => $notification->unread()])>
                        <span aria-hidden="true" @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-brand' => $notification->unread()])></span>
                        <span class="min-w-0">
                            <span class="block font-medium">{{ $notification->data['title'] }}@if ($notification->unread())<span class="sr-only"> (belum dibaca)</span>@endif</span>
                            <span class="block text-sm break-words text-slate-600">{{ $notification->data['body'] }}</span>
                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="mt-1 block text-xs text-slate-500">{{ $notification->created_at->translatedFormat('j M Y, H:i') }}</time>
                        </span>
                    </a>
                </li>
            @empty
                <li class="p-10 text-center text-slate-500">Belum ada notifikasi.</li>
            @endforelse
        </ul>
        @if ($notifications->hasPages())
            <div class="border-t border-slate-100 p-4">{{ $notifications->onEachSide(1)->links() }}</div>
        @endif
    </div>
</x-layouts.admin>
