<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => [$this->isMethod('post') ? 'required' : 'nullable', 'image', 'max:4096'],
            'link' => ['nullable', 'string', 'max:255', 'regex:~^(/(?![/\\\\])|https?://)~i'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'version' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'link.regex' => 'Tulis alamat halaman toko yang diawali garis miring, misalnya /products?category=elektronik.',
            'ends_at.after' => 'Waktu berakhir harus setelah waktu mulai.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['starts_at' => 'waktu mulai', 'ends_at' => 'waktu berakhir'];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $problem = $this->linkProblem()) {
                    $validator->errors()->add('link', $problem);
                }
            },
            function (Validator $validator): void {
                if ($this->filled('version') && $this->input('version') !== $this->route('banner')?->formVersion()) {
                    $validator->errors()->add('version', 'Banner ini baru saja diubah admin lain, jadi isian Anda belum disimpan. Periksa isinya, lalu simpan lagi jika isian Anda yang benar.');
                }
            },
        ];
    }

    /**
     * Tautan ke kategori atau produk yang tidak tampil di toko membuat pembeli tiba di halaman kosong.
     */
    private function linkProblem(): ?string
    {
        $banner = new Banner(['link' => $this->input('link')]);
        $path = (string) parse_url((string) $banner->link, PHP_URL_PATH);

        return match (true) {
            $banner->category_slug && Category::active()->where('slug', $banner->category_slug)->doesntExist() => "Kategori \"{$banner->category_slug}\" tidak ada atau sedang nonaktif.",
            str_starts_with($path, '/products/') && Product::active()->where('slug', basename($path))->doesntExist() => 'Produk di tautan ini tidak ada atau sedang tidak dijual.',
            default => null,
        };
    }
}
