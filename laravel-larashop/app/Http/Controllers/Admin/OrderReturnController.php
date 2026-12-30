<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReturnStatus;
use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Models\OrderReturn;
use App\Services\ReturnService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderReturnController extends Controller
{
    use ReadsFilters;

    public function __construct(protected ReturnService $returnService) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', OrderReturn::class);

        $status = ReturnStatus::from($this->choiceFilter($request, 'status', array_column(ReturnStatus::cases(), 'value'), ReturnStatus::Requested->value));
        $isOpen = in_array($status, [ReturnStatus::Requested, ReturnStatus::Approved, ReturnStatus::Received], true);

        return view('admin.returns.index', [
            // Yang paling lama menunggu ada di atas. Retur yang sudah berakhir diurutkan dari yang terbaru.
            'returns' => OrderReturn::with(['order.user', 'order.returns', 'items.orderItem', 'reviewer', 'receiver', 'refunder'])
                ->where('status', $status)
                ->orderBy('id', $isOpen ? 'asc' : 'desc')
                ->paginate(10)
                ->withQueryString(),
            'counts' => OrderReturn::toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status' => $status,
        ]);
    }

    public function photo(OrderReturn $return, int $index): StreamedResponse
    {
        Gate::authorize('view', $return);

        return $return->photoResponse($index);
    }

    public function approve(Request $request, OrderReturn $return): RedirectResponse
    {
        Gate::authorize('update', $return);

        $data = $request->validate([
            'with_shipping' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        return $this->run(
            fn () => $this->returnService->approve($return, $request->user(), $request->boolean('with_shipping'), $data['note'] ?? null),
            "Retur {$return->number} disetujui. Pembeli diminta mengirim barangnya.",
        );
    }

    public function reject(Request $request, OrderReturn $return): RedirectResponse
    {
        Gate::authorize('update', $return);

        $data = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        return $this->run(fn () => $this->returnService->reject($return, $request->user(), $data['reason']), "Retur {$return->number} ditolak.");
    }

    public function receive(Request $request, OrderReturn $return): RedirectResponse
    {
        Gate::authorize('update', $return);

        $data = $request->validate([
            'sellable' => ['required', 'array'],
            'sellable.*' => ['required', 'integer', 'min:0'],
        ]);

        return $this->run(
            fn () => $this->returnService->receive($return, $request->user(), array_map(intval(...), $data['sellable'])),
            "Barang retur {$return->number} sudah diterima dan stok disesuaikan.",
        );
    }

    public function refund(Request $request, OrderReturn $return): RedirectResponse
    {
        Gate::authorize('refund', $return);

        $data = $request->validate(['reference' => ['required', 'string', 'max:100']]);

        return $this->run(fn () => $this->returnService->refund($return, $request->user(), $data['reference']), "Pengembalian dana {$return->number} tercatat.");
    }

    private function run(Closure $action, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $message);
    }
}
