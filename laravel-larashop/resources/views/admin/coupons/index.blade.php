<x-layouts.admin title="Kupon">
    <x-page-header title="Kupon Diskon" description="Kode promo yang bisa dipakai customer saat checkout.">
        <x-slot:actions>
            <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kupon</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Kode</th><th>Potongan</th><th>Min. Belanja</th><th>Pemakaian</th><th>Berlaku Sampai</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($coupons as $coupon)
                        <tr>
                            <td>
                                <p class="font-mono font-semibold text-slate-900">{{ $coupon->code }}</p>
                                <p class="max-w-xs truncate text-xs text-slate-500">{{ $coupon->description }}</p>
                            </td>
                            <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : rupiah($coupon->value) }}</td>
                            <td>{{ rupiah($coupon->min_purchase) }}</td>
                            <td>{{ $coupon->users_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                            <td>{{ $coupon->expires_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                            <td>
                                @if ($coupon->expires_at?->isPast())
                                    <x-badge color="red">Kedaluwarsa</x-badge>
                                @else
                                    <x-badge :color="$coupon->is_active ? 'green' : 'slate'">{{ $coupon->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.coupons.edit', $coupon)" />
                                <x-delete-button :action="route('admin.coupons.destroy', $coupon)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada kupon.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $coupons->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
