<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Product::class);

        $products = Product::with(['category', 'brand'])
            ->applyFilters($request->only('search', 'category'))
            ->when($request->stock === 'low', fn ($query) => $query->lowStock())
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->pluck('name', 'slug');

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        Gate::authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product(['is_active' => true]),
            ...$this->formOptions(),
        ]);
    }

    public function store(ProductRequest $request)
    {
        Gate::authorize('create', Product::class);

        $data = $request->safe()->except(['thumbnail', 'images', 'delete_images', 'tags']);
        $data['thumbnail'] = $this->uploadFile($request, 'thumbnail', 'products');

        $product = Product::create($data);

        $product->tags()->sync($request->validated('tags', []));
        $this->syncGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        Gate::authorize('update', $product);

        $product->load(['tags', 'images']);

        return view('admin.products.form', [
            'product' => $product,
            ...$this->formOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        Gate::authorize('update', $product);

        $data = $request->safe()->except(['thumbnail', 'images', 'delete_images', 'tags']);
        $data['thumbnail'] = $this->uploadFile($request, 'thumbnail', 'products', $product->thumbnail);

        $product->update($data);
        $product->tags()->sync($request->validated('tags', []));
        $this->syncGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        Gate::authorize('delete', $product);

        $this->deleteFile($product->thumbnail);
        $product->images->each(fn (ProductImage $image) => $this->deleteFile($image->path));

        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    protected function formOptions(): array
    {
        return [
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'tags' => Tag::orderBy('name')->get(),
        ];
    }

    /**
     * Hapus foto galeri yang dicentang & simpan foto galeri baru (multiple upload).
     */
    protected function syncGallery(Request $request, Product $product): void
    {
        $product->images()
            ->whereIn('id', $request->input('delete_images', []))
            ->get()
            ->each(function (ProductImage $image) {
                $this->deleteFile($image->path);
                $image->delete();
            });

        $nextOrder = (int) $product->images()->max('sort_order');

        foreach ($request->file('images', []) as $file) {
            $product->images()->create([
                'path' => $file->store('products/gallery', 'public'),
                'sort_order' => ++$nextOrder,
            ]);
        }
    }
}
