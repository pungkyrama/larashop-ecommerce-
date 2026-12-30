<?php

namespace App\Models;

use App\Services\SmallPhoto;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'subtitle', 'image', 'link', 'sort_order', 'is_active'])]
class Banner extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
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
