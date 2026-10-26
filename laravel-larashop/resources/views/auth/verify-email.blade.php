<x-layouts.auth title="Verifikasi Email">
    <x-slot:subtitle>Terima kasih telah mendaftar!</x-slot:subtitle>

    <div class="space-y-6">
        <p class="text-sm text-slate-600">
            Kami sudah mengirim link verifikasi ke <strong>{{ auth()->user()->email }}</strong>.
            Klik link tersebut untuk mengaktifkan akun Anda. Belum menerima email?
        </p>

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary w-full">Kirim Ulang Link Verifikasi</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary w-full">Keluar</button>
        </form>
    </div>
</x-layouts.auth>
