<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Concerns\ReadsFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ReviewPhoto;
use App\Models\Tag;
use App\Services\ReviewPhotoService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductController extends Controller
{
    use HandlesUploads, ReadsFilters;

    public function __construct(protected StockService $stock) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Product::class);

        $filters = [
            'search' => $this->textFilter($request, 'search'),
            'category' => $this->textFilter($request, 'category'),
            'stock' => $this->choiceFilter($request, 'stock', ['out', 'low', 'safe']),
            'status' => $this->choiceFilter($request, 'status', ['active', 'draft', 'featured']),
        ];

        $products = Product::with(['category', 'brand'])
            ->withCount('variants')
            ->applyFilters($filters)
            ->stockState($filters['stock'])
            ->when($filters['status'] === 'active', fn ($query) => $query->active())
            ->when($filters['status'] === 'draft', fn ($query) => $query->where('is_active', false))
            ->when($filters['status'] === 'featured', fn ($query) => $query->where('is_featured', true))
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::orderBy('name')->pluck('name', 'slug');

        return view('admin.products.index', compact('products', 'categories', 'filters'));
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

        $data = $request->safe()->except(['thumbnail', 'images', 'delete_images', 'tags', 'version']);
        $data['thumbnail'] = $this->uploadFile($request, 'thumbnail', 'products');

        $product = DB::transaction(function () use ($request, $data) {
            $product = Product::create($data);
            $product->tags()->sync($request->validated('tags', []));
            $this->stock->recordInitial($product, $request->user());

            return $product;
        });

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

        $data = $request->safe()->except(['thumbnail', 'images', 'delete_images', 'tags', 'version']);
        $newThumbnail = $this->uploadFile($request, 'thumbnail', 'products');
        $oldThumbnail = null;

        try {
            DB::transaction(function () use ($request, $product, $data, $newThumbnail, &$oldThumbnail) {
                $locked = Product::lockForUpdate()->findOrFail($product->id);

                if ($request->filled('version') && $request->validated('version') !== $locked->formVersion()) {
                    throw ValidationException::withMessages([
                        'version' => 'Produk ini baru saja diubah petugas lain, jadi isian Anda belum disimpan. Periksa perbedaannya, lalu simpan lagi jika isian Anda yang benar.',
                    ]);
                }

                $oldThumbnail = $newThumbnail ? $locked->thumbnail : null;

                $locked->update($newThumbnail ? [...$data, 'thumbnail' => $newThumbnail] : $data);
                $locked->tags()->sync($request->validated('tags', []));
            });
        } catch (Throwable $exception) {
            $this->deleteFile($newThumbnail);

            throw $exception;
        }

        // Foto lama baru dihapus setelah data yang baru tersimpan.
        $this->deleteFile($oldThumbnail);
        $this->syncGallery($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product, ReviewPhotoService $reviewPhotos)
    {
        Gate::authorize('delete', $product);

        $this->deleteFile($product->thumbnail);
        $product->images->each(fn (ProductImage $image) => $this->deleteFile($image->path));

        $photos = ReviewPhoto::whereRelation('review', 'product_id', $product->id)->get();
        $product->delete();
        $reviewPhotos->deleteFiles($photos);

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
