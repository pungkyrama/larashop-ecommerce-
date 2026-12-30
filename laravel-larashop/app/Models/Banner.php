<?php

namespace App\Models;

use App\Services\SmallPhoto;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'subtitle', 'image', 'link', 'sort_order', 'is_active', 'starts_at', 'ends_at'])]
class Banner extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /**
     * Banner yang tampil di toko sekarang: aktif dan berada di dalam jadwalnya.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $start) => $start->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $end) => $end->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    /**
     * Penanda isi formulir edit, supaya perubahan admin lain tidak tertimpa diam-diam.
     */
    public function formVersion(): string
    {
        return hash('sha256', json_encode($this->only($this->getFillable())));
    }

    /**
     * Keadaan di toko sekarang: off, scheduled, ended, atau live.
     */
    protected function state(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            ! $this->is_active => 'off',
            $this->ends_at?->isPast() === true => 'ended',
            $this->starts_at?->isFuture() === true => 'scheduled',
            default => 'live',
        });
    }

    /** Kategori yang dituju tautannya, misalnya "olahraga" dari /products?category=olahraga. */
    protected function categorySlug(): Attribute
    {
        return Attribute::get(function () {
            parse_str((string) parse_url((string) $this->link, PHP_URL_QUERY), $query);

            return is_string($query['category'] ?? null) ? $query['category'] : null;
        });
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => str_starts_with($this->image, 'http')
            ? $this->image
            : Storage::disk('public')->url($this->image));
    }

    protected function imageSmallUrl(): Attribute
    {
        return Attribute::get(fn () => str_starts_with($this->image, 'http')
            ? $this->image
            : SmallPhoto::url($this->image));
    }
}
