<x-layouts.admin :title="$user->exists ? 'Edit Pengguna' : 'Tambah Pengguna'">
    <x-page-header :title="$user->exists ? 'Edit Pengguna' : 'Tambah Pengguna'" />

    <form method="POST" enctype="multipart/form-data"
        action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
        class="card max-w-3xl space-y-5 p-6">
        @csrf
        @if ($user->exists)
            @method('PUT')
        @endif

        <x-form.file name="avatar" label="Foto Profil" :current="$user->exists ? $user->avatar_url : null" />
        @if ($user->exists && $user->avatar)
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-brand focus:ring-brand">
                <span>Hapus foto profil saat ini (gunakan inisial nama)</span>
            </label>
        @endif

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-form.input name="name" label="Nama" :value="$user->name" required />
            <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
            <x-form.input name="phone" label="No. HP" :value="$user->phone" />
            <x-form.select name="role_id" label="Role" :options="$roles" :value="$user->role_id" placeholder="- Pilih Role -" required />
            <x-form.input name="password" type="password" label="Password" :hint="$user->exists ? 'Kosongkan jika tidak ingin mengganti password' : 'Minimal 8 karakter'" />
            <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" />
        </div>

        <x-form.checkbox name="is_active" label="Akun Aktif" description="Nonaktifkan untuk memblokir login pengguna ini" :checked="$user->is_active" />

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-layouts.admin>
