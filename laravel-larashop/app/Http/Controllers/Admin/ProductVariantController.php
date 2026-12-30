<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\VariantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    private const MAX_NAME = 30;

    private const MAX_VALUE = 40;

    public function __construct(protected VariantService $variants) {}

    /**
     * Daftar varian, ditambah tabel kombinasi baru jika petugas sudah mengisi pilihannya (?names[]=Ukuran&values[]=S, M).
     */
    public function index(Request $request, Product $product): View
    {
        Gate::authorize('update', $product);

        $product->load(['variants.image', 'images']);
        $names = $this->optionNames($product);
        $choices = $this->choices($request, $names);
        $problem = $request->has('values') ? $this->problem($request, $choices, $names) : null;

        return view('admin.products.variants', [
            'product' => $product,
            'names' => $names,
            'choices' => $choices,
            'combinations' => $request->has('values') && ! $problem ? $this->variants->missingCombinations($product, $choices) : null,
            'problem' => $problem,
            'version' => VariantService::version($product->variants),
            'photos' => $product->images->values()->mapWithKeys(fn ($image, int $index) => [$image->id => 'Galeri '.($index + 1)])->all(),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $data = $request->validate([
            'names' => ['required', 'list', 'max:'.VariantService::MAX_OPTIONS],
            'names.*' => ['required', 'string', 'max:'.self::MAX_NAME, 'distinct:ignore_case'],
            'variants' => ['required', 'list', 'max:'.VariantService::MAX_VARIANTS],
            'variants.*.values' => ['required', 'list', 'size:'.count((array) $request->input('names'))],
            'variants.*.values.*' => ['required', 'string', 'max:'.self::MAX_VALUE],
            'variants.*.sku' => ['required', 'string', 'max:50', 'distinct:ignore_case', Rule::unique('product_variants', 'sku'), Rule::unique('products', 'sku')],
            'variants.*.price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'variants.*.weight' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], attributes: $this->attributeNames());

        $this->variants->create($product, $request->user(), array_map(fn (array $row) => [
            'options' => array_map(fn (string $name, string $value) => compact('name', 'value'), $data['names'], $row['values']),
            'sku' => $row['sku'],
            'price' => (int) $row['price'],
            'weight' => (int) $row['weight'],
            'stock' => (int) $row['stock'],
        ], $data['variants']));

        return redirect()->route('admin.products.variants.index', $product)
            ->with('success', count($data['variants']).' varian ditambahkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $data = $request->validate([
            'version' => ['nullable', 'string'],
            'variants' => ['required', 'array'],
            'variants.*.sku' => Rule::forEach(fn (mixed $value, string $attribute) => [
                'required', 'string', 'max:50', Rule::unique('product_variants', 'sku')->ignore(explode('.', $attribute)[1]), Rule::unique('products', 'sku'),
            ]),
            'variants.*.price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'variants.*.weight' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variants.*.product_image_id' => ['nullable', Rule::exists('product_images', 'id')->where('product_id', $product->id)],
            'variants.*.is_active' => ['required', 'boolean'],
        ], attributes: $this->attributeNames());

        $this->variants->update($product, $data['variants'], $data['version'] ?? null);

        return redirect()->route('admin.products.variants.index', $product)->with('success', 'Varian berhasil diperbarui.');
    }

    public function destroy(Product $product, ProductVariant $variant): RedirectResponse
    {
        Gate::authorize('update', $product);

        $this->variants->delete($variant);

        return redirect()->route('admin.products.variants.index', $product)->with('success', "Varian {$variant->label} dihapus.");
    }

    /**
     * Produk yang sudah bervarian memakai nama pilihan yang sama untuk varian berikutnya.
     *
     * @return list<string>
     */
    private function optionNames(Product $product): array
    {
        return array_column($product->variants->first()->options ?? [], 'name');
    }

    /**
     * Kesalahan pada pilihan yang ditulis petugas, atau null jika bisa dibuat menjadi kombinasi.
     *
     * @param  array<string, list<string>>  $choices
     * @param  list<string>  $names  nama pilihan yang sudah dipakai produk ini
     */
    private function problem(Request $request, array $choices, array $names): ?string
    {
        $values = Arr::flatten($choices);
        $typed = collect((array) $request->input('names'))->filter(fn (mixed $name) => is_string($name))->map(fn (string $name) => Str::lower(Str::squish($name)))->filter();

        return match (true) {
            $names === [] && $typed->duplicates()->isNotEmpty() => 'Nama kedua pilihan harus berbeda.',
            array_key_exists('', $choices) => 'Tulis nama untuk setiap pilihan yang diisi.',
            $choices === [] => 'Tulis nama pilihan dan isinya, misalnya Ukuran berisi S, M, L.',
            count($choices) < count($names), in_array([], $choices, true) => 'Tulis isi untuk setiap pilihan, dipisahkan koma.',
            max(array_map(mb_strlen(...), array_keys($choices))) > self::MAX_NAME => 'Nama pilihan paling panjang '.self::MAX_NAME.' huruf.',
            max(array_map(mb_strlen(...), $values)) > self::MAX_VALUE => 'Setiap isi pilihan paling panjang '.self::MAX_VALUE.' huruf.',
            array_product(array_map(count(...), $choices)) > VariantService::MAX_VARIANTS => 'Paling banyak '.VariantService::MAX_VARIANTS.' varian per produk.',
            default => null,
        };
    }

    /**
     * Ubah isian "S, M, L" menjadi daftar. Baris tanpa nama dan tanpa isi diabaikan.
     *
     * @param  list<string>  $names
     * @return array<string, list<string>>
     */
    private function choices(Request $request, array $names): array
    {
        $text = fn (string $key, int $index): string => is_string($value = $request->input("{$key}.{$index}")) ? Str::squish($value) : '';

        return collect(range(0, VariantService::MAX_OPTIONS - 1))
            ->mapWithKeys(fn (int $index) => [
                $names[$index] ?? $text('names', $index) => Str::of($text('values', $index))->explode(',')
                    ->map(fn (string $value) => Str::squish($value))
                    ->filter(fn (string $value) => $value !== '')
                    ->unique(fn (string $value) => Str::lower($value))
                    ->values()
                    ->all(),
            ])
            ->reject(fn (array $values, string $name) => $name === '' && $values === [])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function attributeNames(): array
    {
        return [
            'variants.*.sku' => 'SKU',
            'variants.*.price' => 'harga',
            'variants.*.weight' => 'berat',
            'variants.*.stock' => 'stok',
            'variants.*.product_image_id' => 'foto',
        ];
    }
}
