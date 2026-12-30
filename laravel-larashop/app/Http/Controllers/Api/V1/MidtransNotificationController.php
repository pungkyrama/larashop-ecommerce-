<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PaymentAttempt;
use App\Services\Midtrans;
use App\Services\OnlinePaymentService;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifikasi dari Midtrans. Isinya hanya menjadi tanda untuk bertanya, karena bisa datang berulang atau terbalik urutannya.
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, Midtrans $midtrans, OnlinePaymentService $onlinePayments): JsonResponse
    {
        abort_unless($midtrans->isAuthentic($request->all()), 403);

        $attempt = PaymentAttempt::where('reference', $request->input('order_id'))->first();

        // Nomor yang tidak dikenal tetap dijawab 200, supaya Midtrans tidak mengirimnya berulang kali.
        if ($attempt) {
            try {
                $onlinePayments->syncAttempt($attempt);
            } catch (HttpClientException $exception) {
                report($exception);
                abort(503);
            }
        }

        return response()->json(['message' => 'OK']);
    }
}
