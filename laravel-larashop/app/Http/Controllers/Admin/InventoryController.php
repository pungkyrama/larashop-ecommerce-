<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StockReason;
use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    use ReadsFilters;

    public function __construct(protected StockService $stock) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Product::class);

        $filters = [
            'search' => $this->textFilter($request, 'search'),
            'category' => $this->textFilter($request, 'category'),
            'stock' => $this->choiceFilter($request, 'stock', ['out', 'low', 'safe']),
            'status' => $this->choiceFilter($request, 'status', ['active', 'draft']),
        ];
        $filtered = fn () => Product::query()
            ->applyFilters($filters)
            ->when($filters['status'], fn ($query, $status) => $query->where('is_active', $status === 'active'));

        return view('admin.inventory.index', [
            'products' => $filtered()
                ->stockState($filters['stock'])
                ->withSum(['orderItems as sold_quantity' => fn ($query) => $query->whereHas('order', fn ($order) => $order->sold())], 'quantity')
                ->orderBy('stock')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString(),
            'counts' => [
                'all' => $filtered()->count(),
                'out' => $filtered()->outOfStock()->count(),
                'low' => $filtered()->lowStock()->count(),
                'safe' => $filtered()->stockState('safe')->count(),
            ],
            'categories' => Category::orderBy('name')->pluck('name', 'slug'),
            'filters' => $filters,
        ]);
    }

    public function show(Product $product)
    {
        Gate::authorize('update', $product);

        return view('admin.inventory.show', [
            'product' => $product,
            'movements' => $product->stockMovements()->with(['user', 'order:id,invoice_number'])->latest('id')->paginate(15),
            'reasons' => collect(StockReason::manual())->mapWithKeys(fn (StockReason $reason) => [$reason->value => $reason->label()])->all(),
        ]);
    }

    public function store(Request $request, Product $product)
    {
        Gate::authorize('update', $product);

        $data = $request->validate([
            'mode' => ['required', Rule::in(['add', 'subtract', 'set'])],
            'amount' => ['required', 'integer', 'max:1000000', $request->input('mode') === 'set' ? 'min:0' : 'min:1'],
            'reason' => ['required', Rule::enum(StockReason::class)->only(StockReason::manual())],
            'note' => ['nullable', 'required_if:reason,other', 'string', 'max:200'],
            'seen_stock' => ['required', 'integer'],
        ], [
            'note.required_if' => 'Tulis keterangan jika alasannya Lainnya.',
        ], [
            'mode' => 'jenis perubahan',
            'amount' => 'jumlah',
            'reason' => 'alasan',
            'note' => 'keterangan',
        ]);

        $movement = $this->stock->correct($product, $request->user(), [
            ...$data,
            'amount' => (int) $data['amount'],
            'seen_stock' => (int) $data['seen_stock'],
        ]);

        return redirect()->route('admin.inventory.show', $product)
            ->with('success', "Stok {$product->name} sekarang {$movement->stock_after}.");
    }
}
