<x-layouts.admin title="Kurir">
    <x-page-header title="Kurir" description="Jasa pengiriman & ongkos kirim (flat).">
        <x-slot:actions>
            <a href="{{ route('admin.couriers.create') }}" class="btn btn-primary"><i data-lucide="plus" class="size-4"></i> Tambah Kurir</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Kurir</th><th>Kode</th><th>Ongkir</th><th>Estimasi</th><th>Dipakai</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($couriers as $courier)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $courier->name }} <span class="text-slate-500">{{ $courier->service }}</span></td>
                            <td class="text-slate-500">{{ $courier->code }}</td>
                            <td>{{ rupiah($courier->cost) }}</td>
                            <td>{{ $courier->estimate }}</td>
                            <td>{{ $courier->orders_count }} pesanan</td>
                            <td><x-badge :color="$courier->is_active ? 'green' : 'slate'">{{ $courier->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.couriers.edit', $courier)" />
                                <x-delete-button :action="route('admin.couriers.destroy', $courier)" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada kurir.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $couriers->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
