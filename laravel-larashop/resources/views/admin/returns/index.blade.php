<x-layouts.admin title="Retur">
    <x-page-header title="Retur" description="Tinjau pengajuan pembeli, periksa barang yang kembali, lalu catat pengembalian dananya." />

    <nav aria-label="Status retur" class="-mx-4 flex gap-2 overflow-x-auto px-4 py-1 sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach (App\Enums\ReturnStatus::cases() as $option)
            <a href="{{ route('admin.returns.index', ['status' => $option->value]) }}" class="tab" @if ($option === $status) aria-current="true" @endif>
                {{ $option->label() }} <span class="opacity-75">{{ $counts->get($option->value, 0) }}</span>
            </a>
        @endforeach
    </nav>

    <ul class="space-y-4">
        @forelse ($returns as $return)
            <li><x-order-return :return="$return" with-order class="card p-5 sm:p-6" /></li>
        @empty
            <li class="card p-10 text-center text-slate-600">Tidak ada retur di daftar ini.</li>
        @endforelse
    </ul>

    {{ $returns->onEachSide(1)->links() }}
</x-layouts.admin>
