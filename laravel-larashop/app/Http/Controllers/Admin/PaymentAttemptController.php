<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentAttempt;
use App\Services\OnlinePaymentService;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PaymentAttemptController extends Controller
{
    /**
     * Tanyakan ulang semua percobaan, termasuk yang sudah ditutup atau lunas.
     */
    public function check(Order $order, OnlinePaymentService $onlinePayments): RedirectResponse
    {
        Gate::authorize('update', $order);

        try {
            $order->paymentAttempts->each($onlinePayments->syncAttempt(...));
        } catch (HttpClientException $exception) {
            report($exception);

            return back()->with('error', 'Midtrans belum bisa dihubungi. Coba lagi sebentar lagi.');
        }

        return back()->with('success', 'Status pembayaran online sudah diperiksa.');
    }

    public function resolve(Request $request, PaymentAttempt $attempt): RedirectResponse
    {
        Gate::authorize('update', $attempt->order);

        $data = $request->validate(['resolution' => ['required', 'string', 'max:200']], attributes: ['resolution' => 'tindakan']);

        // Hanya sekali, supaya catatan petugas pertama tidak tertimpa petugas lain.
        $resolved = PaymentAttempt::whereKey($attempt->id)->needsAttention()
            ->update([...$data, 'resolved_by' => $request->user()->id, 'resolved_at' => now()]);

        return $resolved
            ? back()->with('success', 'Pembayaran ditandai sudah ditangani.')
            : back()->with('error', 'Pembayaran ini sudah ditangani petugas lain.');
    }
}
