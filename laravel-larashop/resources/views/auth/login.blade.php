<x-layouts.auth title="Masuk ke Panel Admin">
    <x-slot:subtitle>Gunakan akun admin atau staff Anda.</x-slot:subtitle>

    {{-- Pembeli masuk lewat aplikasi toko, bukan lewat panel --}}
    <nav aria-label="Masuk sebagai" class="mb-6">
        <p class="mb-2 text-sm font-medium text-slate-700">Masuk sebagai</p>
        <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-200/70 p-1 text-sm font-semibold">
            <a href="{{ config('shop.frontend_url') }}/login{{ $hasDemo ? '?demo=1' : '' }}" class="flex min-h-11 items-center justify-center gap-2 rounded-lg text-slate-600 transition hover:bg-white hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-brand">
                <i data-lucide="store" class="size-4"></i> Pembeli
            </a>
            <a href="{{ route('login', $hasDemo ? ['demo' => 1] : []) }}" aria-current="page" class="flex min-h-11 items-center justify-center gap-2 rounded-lg bg-brand text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand">
                <i data-lucide="layout-dashboard" class="size-4"></i> Admin
            </a>
        </div>
        @if ($hasDemo)
            <p class="mt-2 text-xs text-slate-500">{{ $filled ? 'Akun demo sudah terisi. Tekan Masuk.' : 'Klik Pembeli atau Admin untuk mengisi akun demo.' }}</p>
        @endif
    </nav>

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="Email" placeholder="admin@larashop.test" :value="$filled['email'] ?? null" required :autofocus="! $filled" />

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium text-slate-700">Password</label>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-brand hover:text-brand/80">Lupa password?</a>
            </div>
            <x-form.input name="password" type="password" :value="$filled['password'] ?? null" required />
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded accent-brand"> Ingat saya
        </label>

        <button type="submit" @if ($filled) autofocus @endif class="btn btn-primary w-full">Masuk</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        Belum punya akun staff? <a href="{{ route('register') }}" class="font-medium text-brand hover:text-brand/80">Daftar di sini</a>
    </p>
</x-layouts.auth>
