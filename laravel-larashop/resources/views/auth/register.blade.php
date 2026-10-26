<x-layouts.auth title="Daftar Akun Staff">
    <x-slot:subtitle>Akun baru perlu verifikasi email & persetujuan admin.</x-slot:subtitle>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-form.input name="name" label="Nama Lengkap" required autofocus />
        <x-form.input name="email" type="email" label="Email" required />
        <x-form.input name="phone" label="No. HP" placeholder="08xxxxxxxxxx" />
        <x-form.input name="password" type="password" label="Password" hint="Minimal 8 karakter." required />
        <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password" required />

        <button type="submit" class="btn btn-primary w-full">Daftar</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Masuk</a>
    </p>
</x-layouts.auth>
