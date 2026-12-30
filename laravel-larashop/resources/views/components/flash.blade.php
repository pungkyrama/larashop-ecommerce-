@if (session('success'))
    <div role="status" class="flex items-center gap-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-600/20">
        <i data-lucide="circle-check" class="size-5 shrink-0 text-emerald-600"></i>
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div role="alert" class="flex items-center gap-3 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-600/20">
        <i data-lucide="circle-alert" class="size-5 shrink-0 text-rose-600"></i>
        {{ session('error') }}
    </div>
@endif
