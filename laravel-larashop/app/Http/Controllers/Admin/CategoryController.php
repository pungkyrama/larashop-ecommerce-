<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $categories = Category::withCount('products')
            ->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))
            ->ordered()
            ->paginate(10)
            ->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true])]);
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['image'] = $this->uploadFile($request, 'image', 'categories');
        $data['sort_order'] = Category::max('sort_order') + 1;

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();
        $data['image'] = $this->uploadFile($request, 'image', 'categories', $category->image);

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Tukar tempat dengan kategori di atas atau di bawahnya. Nomornya dirapikan sekalian, jadi nomor kembar tidak mengganggu.
     */
    public function move(Request $request, Category $category)
    {
        $step = $request->validate(['direction' => ['required', 'in:up,down']])['direction'] === 'up' ? -1 : 1;

        DB::transaction(function () use ($category, $step) {
            $ids = Category::ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($category->id, $ids, true);
            $to = $from + $step;

            if (! isset($ids[$to])) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $index => $id) {
                Category::whereKey($id)->where('sort_order', '!=', $index + 1)->update(['sort_order' => $index + 1]);
            }
        });

        return back()->withFragment("kategori-{$category->id}");
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori tidak bisa dihapus karena masih memiliki produk.');
        }

        $this->deleteFile($category->image);
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }
}
