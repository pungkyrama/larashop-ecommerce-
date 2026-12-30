<x-layouts.admin title="Profil Saya">
    <x-page-header title="Profil Saya" description="Perbarui informasi akun dan password Anda." />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="card space-y-5 p-6 lg:col-span-2">
            @csrf
            @method('PUT')
            <h3 class="font-semibold">Informasi Akun</h3>

            <x-form.file name="avatar" label="Foto Profil" :current="$user->avatar_url" />
            @if ($user->avatar)
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-slate-300 text-brand focus:ring-brand">
                    <span>Hapus foto profil saat ini (gunakan inisial nama)</span>
                </label>
            @endif

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Nama" :value="$user->name" required />
                <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
                <x-form.input name="phone" label="No. HP" :value="$user->phone" />
                <x-form.select name="gender" label="Jenis Kelamin" placeholder="- Pilih -"
                    :options="['male' => 'Laki-laki', 'female' => 'Perempuan']" :value="$user->profile?->gender" />
                <x-form.input name="birth_date" type="date" label="Tanggal Lahir" :value="$user->profile?->birth_date?->format('Y-m-d')" />
            </div>

            <x-form.textarea name="bio" label="Bio" :value="$user->profile?->bio" rows="3" />

            <div class="flex justify-end">
                <button class="btn btn-primary">Simpan Profil</button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.profile.password') }}" class="card h-fit space-y-5 p-6">
            @csrf
            @method('PUT')
            <h3 class="font-semibold">Ubah Password</h3>

            <x-form.input name="current_password" type="password" label="Password Saat Ini" required />
            <x-form.input name="password" type="password" label="Password Baru" required />
            <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password Baru" required />

            <button class="btn btn-primary w-full">Ubah Password</button>
        </form>
    </div>
</x-layouts.admin>
