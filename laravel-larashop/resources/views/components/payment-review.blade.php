@props(['order'])

{{-- proof_version memastikan keputusan berlaku untuk bukti yang sedang dilihat petugas --}}
<div {{ $attributes->class('space-y-3') }}>
    <form method="POST" action="{{ route('admin.orders.payment.verify', $order) }}" data-confirm="Dana {{ rupiah($order->payment->amount) }} untuk {{ $order->invoice_number }} sudah masuk ke rekening toko?">
        @csrf
        <input type="hidden" name="proof_version" value="{{ $order->payment->proof_version }}">
        <button class="btn btn-primary w-full sm:w-auto"><i data-lucide="badge-check" class="size-4"></i> Verifikasi Pembayaran</button>
    </form>
    <details class="text-sm">
        <summary class="cursor-pointer font-medium text-rose-700">Tolak bukti ini</summary>
        <form method="POST" action="{{ route('admin.orders.payment.reject', $order) }}" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end">
            @csrf
            <input type="hidden" name="proof_version" value="{{ $order->payment->proof_version }}">
            <label class="filter-label flex-1">Alasan, akan dibaca pelanggan
                <input name="reason" maxlength="200" required placeholder="Contoh: nominal tidak sesuai" class="form-input mt-1">
            </label>
            <button class="btn btn-danger">Tolak</button>
        </form>
    </details>
</div>
