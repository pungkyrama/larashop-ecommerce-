<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Baca filter dari URL. Isi yang tidak dikenali diabaikan, karena URL bebas diubah dan tidak perlu halaman galat.
 */
trait ReadsFilters
{
    protected function textFilter(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? Str::limit(trim($value), 100, '') : null;
    }

    /**
     * @param  list<string>  $allowed
     */
    protected function choiceFilter(Request $request, string $key, array $allowed, ?string $default = null): ?string
    {
        $value = $this->textFilter($request, $key);

        return in_array($value, $allowed, true) ? $value : $default;
    }

    protected function dateFilter(Request $request, string $key): ?Carbon
    {
        $value = $this->textFilter($request, $key) ?? '';

        return Carbon::hasFormat($value, 'Y-m-d') ? Carbon::createFromFormat('Y-m-d', $value)->startOfDay() : null;
    }

    /**
     * % dan _ dicari sebagai huruf biasa.
     */
    protected function likeKeyword(string $search): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
    }
}
