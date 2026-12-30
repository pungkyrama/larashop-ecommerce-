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
            ->stockItems()
            ->applyFilters($filters)
            ->when($filters['status'], fn ($query, $status) => $query->stockItemOnSale($status === 'active'));

        return view('admin.inventory.index', [
            'items' => $filtered()
                ->stockItemState($filters['stock'])
                ->withCasts(['variant_options' => 'array', 'stock_left' => 'integer', 'variant_active' => 'boolean'])
                ->withSum(['orderItems as sold_quantity' => fn ($query) => $query
                    ->whereHas('order', fn ($order) => $order->sold())
                    ->where(fn ($query) => $query->whereNull('product_variants.id')->orWhereColumn('order_items.variant_id', 'product_variants.id'))], 'quantity')
                ->orderBy('stock_left')
                ->orderBy('products.name')
                ->orderBy('product_variants.sort_order')
                ->orderBy('product_variants.id')
                ->paginate(15)
                ->withQueryString(),
            'counts' => [
                'all' => $filtered()->count(),
                'out' => $filtered()->stockItemState('out')->count(),
                'low' => $filtered()->stockItemState('low')->count(),
                'safe' => $filtered()->stockItemState('safe')->count(),
            ],
            'categories' => Category::orderBy('name')->pluck('name', 'slug'),
            'filters' => $filters,
        ]);
    }

    /**
     * Produk bervarian: pilih variannya dulu lewat ?variant=ID, karena stoknya ada di setiap varian.
     */
    public function show(Request $request, Product $product)
    {
        Gate::authorize('update', $product);

        $variant = $request->filled('variant') ? $product->variants()->findOrFail($request->integer('variant')) : null;

        return view('admin.inventory.show', [
            'product' => $product->load('variants'),
            'variant' => $variant,
            'movements' => $product->stockMovements()
                ->when($variant, fn ($query) => $query->where('variant_id', $variant->id))
                ->with(['user', 'order:id,invoice_number'])
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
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
            'variant_id' => ['nullable', 'integer'],
        ], [
            'note.required_if' => 'Tulis keterangan jika alasannya Lainnya.',
        ], [
            'mode' => 'jenis perubahan',
            'amount' => 'jumlah',
            'reason' => 'alasan',
            'note' => 'keterangan',
        ]);

        $variant = isset($data['variant_id']) ? $product->variants()->findOrFail($data['variant_id']) : null;
        $movement = $this->stock->correct($product, $request->user(), [
            ...$data,
            'amount' => (int) $data['amount'],
            'seen_stock' => (int) $data['seen_stock'],
        ], $variant);

        return redirect()->route('admin.inventory.show', $variant ? [$product, 'variant' => $variant] : $product)
            ->with('success', "Stok {$product->name}".($variant ? " ({$variant->label})" : '')." sekarang {$movement->stock_after}.");
    }
}
