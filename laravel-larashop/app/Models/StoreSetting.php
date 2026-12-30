<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Teks toko yang bisa diubah admin, satu baris untuk setiap kunci.
 */
#[Fillable(['key', 'value'])]
class StoreSetting extends Model
{
    /**
     * Kolom footer dan isi awalnya. null = tidak ditampilkan di toko.
     *
     * @var array<string, string|null>
     */
    private const FOOTER = [
        'about' => 'Toko ini adalah proyek portofolio. Produk, harga, dan ulasannya hanya contoh.',
        'email' => null,
        'phone' => null,
        'hours' => null,
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @return array{about:string|null, email:string|null, phone:string|null, hours:string|null}
     */
    public static function footer(): array
    {
        $saved = self::whereIn('key', array_map(self::footerKey(...), array_keys(self::FOOTER)))->pluck('value', 'key');

        return collect(self::FOOTER)
            ->map(fn (?string $default, string $field) => $saved->has(self::footerKey($field)) ? $saved[self::footerKey($field)] : $default)
            ->all();
    }

    /**
     * @param  array{about:string|null, email:string|null, phone:string|null, hours:string|null}  $values
     */
    public static function saveFooter(array $values): void
    {
        DB::transaction(function () use ($values) {
            foreach (array_keys(self::FOOTER) as $field) {
                self::updateOrCreate(['key' => self::footerKey($field)], ['value' => $values[$field]]);
            }
        });
    }

    /**
     * Berubah setiap kali isinya berubah, untuk mengenali formulir yang sudah usang.
     */
    public static function footerVersion(): string
    {
        return hash('sha256', json_encode(self::footer()));
    }

    private static function footerKey(string $field): string
    {
        return "footer_{$field}";
    }
}
