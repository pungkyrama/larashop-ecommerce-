@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="flex min-h-full">
        {{-- Panel kiri (dekorasi) --}}
        <div class="relative hidden w-1/2 overflow-hidden bg-indigo-600 lg:block">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_left,_rgba(255,255,255,0.18),_transparent_55%)]"></div>
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-semibold">
                    <span class="grid size-9 place-items-center rounded-xl bg-white/15"><i data-lucide="shopping-bag" class="size-5"></i></span>
                    {{ config('app.name') }}
                </a>
                <div>
                    <h2 class="text-3xl font-semibold leading-tight">Kelola toko online Anda<br>dengan mudah.</h2>
                    <p class="mt-3 max-w-md text-indigo-100">Panel admin untuk mengatur produk, pesanan, pembayaran, dan pelanggan dalam satu tempat.</p>
                </div>
                <p class="text-sm text-indigo-200">&copy; {{ date('Y') }} {{ config('app.name') }}</p>
            </div>
        </div>

        {{-- Panel kanan (form) --}}
        <div class="flex flex-1 items-center justify-center px-6 py-12">
            <div class="w-full max-w-sm">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                @isset($subtitle)
                    <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                @endisset

                @if (session('status'))
                    <div class="mt-6 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-700 ring-1 ring-emerald-600/20">
                        {{ session('status') }}
                    </div>
                @endif

                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
