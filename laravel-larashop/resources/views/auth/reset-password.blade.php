<x-layouts.auth title="Reset Password">
    <x-slot:subtitle>Buat password baru untuk akun Anda.</x-slot:subtitle>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.input name="email" type="email" label="Email" :value="$email" required />
        <x-form.input name="password" type="password" label="Password Baru" required autofocus />
        <x-form.input name="password_confirmation" type="password" label="Konfirmasi Password Baru" required />
        <button type="submit" class="btn btn-primary w-full">Simpan Password Baru</button>
    </form>
</x-layouts.auth>
