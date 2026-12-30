<?php

namespace App\Http\Resources;

use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'description' => $this->description,
            // Produk bervarian: price harga termurah dan max_price termahal. Produk tanpa varian: max_price null.
            'price' => $this->price,
            'max_price' => $this->max_price,
            'has_variants' => $this->hasVariants(),
            'stock' => $this->stock,
            'weight' => $this->weight,
            'is_featured' => $this->is_featured,
            'thumbnail_url' => $this->thumbnail_url,
            'rating' => round((float) $this->rating_avg, 1),
            'reviews_count' => $this->whenCounted('reviews'),
            'is_wishlisted' => (bool) ($this->is_wishlisted ?? false),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => $image->url,
            ])),
            'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn (ProductVariant $variant) => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'options' => $variant->options,
                'price' => $variant->price,
                'stock' => $variant->stock,
                'weight' => $variant->weight,
                'image_url' => $variant->image?->url,
            ])),
        ];
    }
}
