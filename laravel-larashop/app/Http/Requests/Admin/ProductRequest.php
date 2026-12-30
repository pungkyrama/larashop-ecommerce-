<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'name' => ['required', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($this->route('product')), Rule::unique('product_variants')],
            'description' => ['nullable', 'string'],
            // Harga produk bervarian diatur di halaman Varian.
            'price' => [Rule::excludeIf((bool) $this->route('product')?->hasVariants()), 'required', 'integer', 'min:0'],
            // Setelah produk dibuat, stok hanya berubah lewat halaman Stok supaya selalu ada catatannya.
            'stock' => [Rule::excludeIf($this->route('product') !== null), 'required', 'integer', 'min:0'],
            'version' => ['nullable', 'string'],
            'weight' => ['required', 'integer', 'min:0'],
            'thumbnail' => ['nullable', 'image', 'max:2048'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'max:2048'],
            'delete_images' => ['nullable', 'array'],
            'delete_images.*' => ['integer'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'kategori',
            'brand_id' => 'brand',
            'name' => 'nama produk',
            'price' => 'harga',
            'stock' => 'stok',
            'weight' => 'berat',
            'images.*' => 'foto galeri',
        ];
    }
}
