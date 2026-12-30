<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Antrean pembayaran. Verifikasi dan penolakan tetap lewat OrderController.
 */
class PaymentController extends Controller
{
    use ReadsFilters;

    public function __invoke(Request $request)
    {
        Gate::authorize('viewAny', Order::class);

        $states = OrderController::PAYMENT_STATES;
        $state = $this->choiceFilter($request, 'state', array_keys($states), 'review');
        $payment = fn (string $column) => Payment::select($column)->whereColumn('order_id', 'orders.id');

        $orders = Order::with(['user', 'payment.verifier', 'paymentAttempts.resolver'])->paymentState($state);

        // Yang paling lama menunggu diperiksa ada di atas. Daftar lain diurutkan dari yang terbaru.
        match ($state) {
            'review' => $orders->orderBy($payment('proof_uploaded_at')),
            'unpaid' => $orders->orderBy('payment_due_at'),
            default => $orders->orderByDesc($payment('verified_at')),
        };

        return view('admin.payments.index', [
            'orders' => $orders->orderBy('id')->paginate(10)->withQueryString(),
            'counts' => array_map(fn (string $key) => Order::paymentState($key)->count(), array_combine(array_keys($states), array_keys($states))),
            'states' => $states,
            'state' => $state,
        ]);
    }
}
