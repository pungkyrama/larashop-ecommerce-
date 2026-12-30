<x-layouts.admin title="Pengguna">
    <x-page-header title="Pengguna" description="Kelola akun admin, staff, dan customer.">
        <x-slot:actions>
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i data-lucide="user-plus" class="size-4"></i> Tambah Pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 border-b border-slate-100 p-4">
            <input type="search" name="search" value="{{ request('search') }}" aria-label="Cari nama atau email" placeholder="Cari nama / email..." class="form-input max-w-xs">
            <select name="role" class="form-input w-auto">
                <option value="">Semua Role</option>
                @foreach ($roles as $slug => $name)
                    <option value="{{ $slug }}" @selected(request('role') === $slug)>{{ $name }}</option>
                @endforeach
            </select>
            <button class="btn btn-secondary">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr><th>Pengguna</th><th>Role</th><th>Pesanan</th><th>Status</th><th>Terdaftar</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $user->avatar_url }}" alt="" class="size-10 rounded-full object-cover">
                                    <div>
                                        <p class="font-medium text-slate-900">{{ $user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <x-badge :color="match ($user->role?->slug) { 'admin' => 'brand', 'staff' => 'blue', default => 'slate' }">{{ $user->role?->name ?? '-' }}</x-badge>
                            </td>
                            <td>{{ $user->orders_count }}</td>
                            <td class="space-x-1">
                                <x-badge :color="$user->is_active ? 'green' : 'red'">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
                                @unless ($user->hasVerifiedEmail())
                                    <x-badge color="yellow">Belum verifikasi</x-badge>
                                @endunless
                            </td>
                            <td class="text-slate-500">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-right whitespace-nowrap">
                                <x-edit-button :href="route('admin.users.edit', $user)" />
                                @can('delete', $user)
                                    <x-delete-button :action="route('admin.users.destroy', $user)" message="Hapus pengguna {{ $user->name }}?" />
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-500">Pengguna tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 p-4">{{ $users->onEachSide(1)->links() }}</div>
    </div>
</x-layouts.admin>
