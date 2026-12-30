<x-layouts.admin title="Cari">
    <form role="search" class="flex gap-3">
        <input type="search" name="q" value="{{ $search }}" aria-label="Kata kunci" placeholder="Nama produk, SKU, invoice, atau nama pelanggan" maxlength="100" class="form-input" autofocus>
        <button class="btn btn-primary">Cari</button>
    </form>

    @if (! $search)
        <p class="text-sm text-slate-600">Tulis kata kunci untuk mencari.</p>
    @elseif ($products->isEmpty() && $orders->isEmpty() && $users->isEmpty())
        <p class="card p-10 text-center text-slate-600">Tidak ada hasil untuk "{{ $search }}".</p>
    @else
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            @if ($products->isNotEmpty())
                <x-task-card title="Produk" :count="$products->count()" :href="route('admin.products.index', ['search' => $search])" empty="">
                    @foreach ($products as $product)
                        <x-task-item :href="route('admin.products.edit', $product)" :title="$product->name" :subtitle="$product->sku.' · '.$product->category->name" :value="rupiah($product->price)" />
                    @endforeach
                </x-task-card>
            @endif
            @if ($orders->isNotEmpty())
                <x-task-card title="Pesanan" :count="$orders->count()" :href="route('admin.orders.index', ['search' => $search])" empty="">
                    @foreach ($orders as $order)
                        <x-task-item :href="route('admin.orders.show', $order)" :title="$order->invoice_number" :subtitle="$order->user->name">
                            <x-badge :color="$order->status->color()">{{ $order->status->label() }}</x-badge>
                        </x-task-item>
                    @endforeach
                </x-task-card>
            @endif
            @if ($users->isNotEmpty())
                <x-task-card title="Pengguna" :count="$users->count()" :href="route('admin.users.index', ['search' => $search])" empty="">
                    @foreach ($users as $user)
                        <x-task-item :href="route('admin.users.edit', $user)" :title="$user->name" :subtitle="$user->email" :value="$user->role?->name" />
                    @endforeach
                </x-task-card>
            @endif
        </div>
    @endif
</x-layouts.admin>
