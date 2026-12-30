<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <x-favicon />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex h-full items-center justify-center bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="max-w-lg px-6 text-center">
        <x-logo symbol class="mx-auto h-16" />
        <h1 class="mt-6 text-3xl font-semibold tracking-tight">{{ config('app.name') }}</h1>
        <p class="mt-3 text-slate-500">Backend Laravel 13 untuk toko online: Panel Admin (Blade + Tailwind) dan RESTful API untuk aplikasi React.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-primary"><i data-lucide="layout-dashboard" class="size-4"></i> Panel Admin</a>
            <a href="{{ config('shop.frontend_url') }}" class="btn btn-secondary"><i data-lucide="store" class="size-4"></i> Buka Toko</a>
        </div>
    </div>
</body>
</html>
