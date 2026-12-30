<?php

namespace App\Models;

use App\Models\Scopes\SampleDataOnly;
use App\Notifications\QueuedVerifyEmail;
use App\Services\DemoLogin;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['role_id', 'name', 'email', 'phone', 'avatar', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token'])]
#[ScopedBy(SampleDataOnly::class)]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function cartMerges(): HasMany
    {
        return $this->hasMany(CartMerge::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlist(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withTimestamps();
    }

    public function usedCoupons(): BelongsToMany
    {
        return $this->belongsToMany(Coupon::class)->withPivot('order_id')->withTimestamps();
    }

    /**
     * Pengguna data contoh, dikenali dari alamat email yang tidak bisa dimiliki siapa pun.
     */
    #[Scope]
    protected function sample(Builder $query): void
    {
        $query->where(function (Builder $query) {
            foreach (DemoLogin::SAMPLE_DOMAINS as $domain) {
                $query->orWhereLike('email', "%@{$domain}");
            }
        });
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role?->slug, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(Role::STAFF);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(Role::CUSTOMER);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->avatar
            ? Storage::disk('public')->url($this->avatar)
            : $this->initialsAvatar());
    }

    /**
     * Gambar inisial nama, dibuat di sini supaya nama pengguna tidak dikirim ke situs lain.
     */
    private function initialsAvatar(): string
    {
        $initials = Str::of($this->name)->squish()->explode(' ')->take(2)
            ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 1)))->implode('');

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" fill="#8c2f48"/>'
            .'<text x="40" y="41" fill="#fff" font-family="sans-serif" font-size="32" font-weight="600" text-anchor="middle" dominant-baseline="central">'.e($initials).'</text></svg>'
        );
    }
}
