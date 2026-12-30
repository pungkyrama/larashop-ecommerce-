<x-layouts.admin title="Ulasan">
    <x-page-header title="Ulasan Produk" description="Moderasi ulasan dari customer." />

    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 border-b border-slate-100 p-4">
            <select name="rating" class="form-input w-auto">
                <option value="">Semua Rating</option>
                @foreach (range(5, 1) as $star)
                    <option value="{{ $star }}" @selected(request('rating') == $star)>{{ $star }} Bintang</option>
                @endforeach
            </select>
            <select name="approved" class="form-input w-auto">
                <option value="">Semua Status</option>
                <option value="1" @selected(request('approved') === '1')>Ditampilkan</option>
                <option value="0" @selected(request('approved') === '0')>Disembunyikan</option>
            </select>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="waiting" value="1" @checked(request()->boolean('waiting')) class="size-4 rounded border-slate-300 accent-brand">
                Foto menunggu persetujuan
            </label>
            <button class="btn btn-secondary">Filter</button>
        </form>

        <ul class="divide-y divide-slate-100">
            @forelse ($reviews as $review)
                <li class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start">
                    <img src="{{ $review->user->avatar_url }}" alt="" class="size-10 rounded-full">
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-medium">{{ $review->user->name }}</p>
                            <span class="text-amber-600" role="img" aria-label="{{ $review->rating }} dari 5 bintang">{{ str_repeat('★', $review->rating) }}<span class="text-slate-300" aria-hidden="true">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                            @unless ($review->is_approved)
                                <x-badge>Disembunyikan</x-badge>
                            @endunless
                        </div>
                        <p class="text-xs text-slate-500">{{ $review->product->name }} · {{ $review->created_at->diffForHumans() }}</p>
                        <p class="mt-2 text-sm text-slate-700">{{ $review->comment }}</p>
                        @if ($review->photos->isNotEmpty())
                            <ul class="mt-3 flex flex-wrap gap-4">
                                @foreach ($review->photos as $photo)
                                    <li class="w-36 space-y-2">
                                        <a href="{{ route('admin.review-photos.show', $photo) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg bg-slate-50 ring-1 ring-slate-200 focus-visible:outline-2 focus-visible:outline-brand">
                                            <img src="{{ route('admin.review-photos.show', $photo) }}" alt="Foto {{ $loop->iteration }} dari {{ $review->user->name }}, buka ukuran penuh" loading="lazy" class="aspect-square w-full object-cover">
                                        </a>
                                        <div class="flex items-center justify-between gap-1">
                                            @if ($photo->is_approved)
                                                <x-badge color="green">Tampil</x-badge>
                                            @else
                                                <form method="POST" action="{{ route('admin.review-photos.approve', $photo) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-primary btn-sm">Setujui</button>
                                                </form>
                                            @endif
                                            <x-delete-button :action="route('admin.review-photos.destroy', $photo)" />
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <div class="flex items-center gap-1">
                        <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-secondary btn-sm">{{ $review->is_approved ? 'Sembunyikan' : 'Tampilkan' }}</button>
                        </form>
                        <x-delete-button :action="route('admin.reviews.destroy', $review)" />
                    </div>
                </li>
            @empty
                <li class="p-10 text-center text-slate-500">Belum ada ulasan.</li>
            @endforelse
        </ul>
        <div class="border-t border-slate-100 p-4">{{ $reviews->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
