<x-layouts.auth title="Lupa Password">
    <x-slot:subtitle>Masukkan email Anda, kami akan mengirim link untuk reset password.</x-slot:subtitle>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="Email" required autofocus />
        <button type="submit" class="btn btn-primary w-full">Kirim Link Reset</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500">&larr; Kembali ke halaman masuk</a>
    </p>
</x-layouts.auth>
