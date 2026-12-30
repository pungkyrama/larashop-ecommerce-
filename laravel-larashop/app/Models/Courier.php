<?php

namespace App\Models;

use App\Enums\ShippingZone;
use Database\Factories\CourierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'code', 'service', 'rates', 'is_active'])]
class Courier extends Model
{
    /** @use HasFactory<CourierFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Tarif per kilogram dan estimasi untuk setiap wilayah. Wilayah yang tidak ada di sini berarti tidak dilayani.
     *
     * @return Attribute<array<string, array{cost:int, estimate:string}>, array<string, array{cost:int|string, estimate:string}>>
     */
    protected function rates(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => json_decode($value ?? '[]', true),
            set: fn (array $rates) => json_encode(collect(ShippingZone::cases())
                ->filter(fn (ShippingZone $zone) => isset($rates[$zone->value]))
                ->mapWithKeys(fn (ShippingZone $zone) => [$zone->value => [
                    'cost' => (int) $rates[$zone->value]['cost'],
                    'estimate' => $rates[$zone->value]['estimate'],
                ]])),
        );
    }

    /**
     * Nama lengkap layanan, misalnya "JNE REG".
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => "{$this->name} {$this->service}");
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
