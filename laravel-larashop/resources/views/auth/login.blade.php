<x-layouts.auth title="Masuk ke Panel Admin">
    <x-slot:subtitle>Gunakan akun admin atau staff Anda.</x-slot:subtitle>

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-form.input name="email" type="email" label="Email" placeholder="admin@larashop.test" required autofocus />

        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="text-sm font-medium text-slate-700">Password</label>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500">Lupa password?</a>
            </div>
            <x-form.input name="password" type="password" required />
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded accent-indigo-600"> Ingat saya
        </label>

        <button type="submit" class="btn btn-primary w-full">Masuk</button>
    </form>

    <p class="mt-8 text-center text-sm text-slate-500">
        Belum punya akun staff? <a href="{{ route('register') }}" class="font-medium text-indigo-600 hover:text-indigo-500">Daftar di sini</a>
    </p>
</x-layouts.auth>
