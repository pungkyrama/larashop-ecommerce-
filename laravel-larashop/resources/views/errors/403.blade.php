<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · Akses Ditolak</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex h-full items-center justify-center bg-slate-50 font-sans text-slate-900">
    <div class="px-6 text-center">
        <p class="text-sm font-semibold text-indigo-600">403</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">Akses Ditolak</h1>
        <p class="mt-3 text-slate-500">{{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.' }}</p>
        <a href="{{ url()->previous() }}" class="btn btn-secondary mt-8">Kembali</a>
    </div>
</body>
</html>
