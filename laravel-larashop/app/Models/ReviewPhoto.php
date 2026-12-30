<?php

namespace App\Models;

use App\Models\Scopes\SampleDataOnly;
use Database\Factories\ReviewPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foto dari pembeli. Sebelum disetujui petugas, berkasnya ada di disk privat dan tidak punya alamat publik.
 */
#[Fillable(['path', 'is_approved'])]
#[ScopedBy(SampleDataOnly::class)]
class ReviewPhoto extends Model
{
    /** @use HasFactory<ReviewPhotoFactory> */
    use HasFactory;

    public const FOLDER = 'reviews';

    public const WAITING_DISK = 'local';

    public const PUBLIC_DISK = 'public';

    protected function casts(): array
    {
        return ['is_approved' => 'boolean'];
    }

    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('is_approved', false);
    }

    public function disk(): string
    {
        return $this->is_approved ? self::PUBLIC_DISK : self::WAITING_DISK;
    }

    /**
     * Untuk petugas, juga sebelum fotonya disetujui.
     */
    public function response(): StreamedResponse
    {
        abort_unless(Storage::disk($this->disk())->exists($this->path), 404);

        return Storage::disk($this->disk())->response($this->path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function url(): Attribute
    {
        return Attribute::get(fn () => $this->is_approved ? Storage::disk(self::PUBLIC_DISK)->url($this->path) : null);
    }
}
