<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Ulasan beserta fotonya. Ulasannya langsung tampil, fotonya menunggu persetujuan petugas.
 */
class ReviewPhotoService
{
    /**
     * Lebar dalam piksel, cukup untuk dibuka penuh di layar komputer.
     */
    private const WIDTH = 1280;

    /**
     * @param  array{rating:int, comment?:string|null}  $data
     * @param  list<UploadedFile>  $photos
     */
    public function submit(Product $product, User $user, array $data, array $photos): Review
    {
        $disk = Storage::disk(ReviewPhoto::WAITING_DISK);
        $paths = [];

        try {
            foreach ($photos as $index => $photo) {
                $contents = SmallPhoto::redraw($photo->get(), self::WIDTH)
                    ?? throw ValidationException::withMessages(["photos.{$index}" => 'Foto ke-'.($index + 1).' tidak bisa dibaca atau lebih besar dari 20 megapiksel.']);
                $path = ReviewPhoto::FOLDER.'/'.Str::uuid().'.webp';
                $paths[] = $path;
                $disk->put($path, $contents);
            }

            return DB::transaction(function () use ($product, $user, $data, $paths) {
                $review = $product->reviews()->create([...$data, 'user_id' => $user->id]);
                $review->photos()->createMany(array_map(fn (string $path) => ['path' => $path], $paths));

                return $review;
            });
        } catch (Throwable $exception) {
            $disk->delete($paths);

            // Dua kiriman bersamaan sama-sama lolos pemeriksaan izin, lalu yang kedua ditolak database.
            throw $exception instanceof UniqueConstraintViolationException
                ? ValidationException::withMessages(['rating' => 'Anda sudah memberikan ulasan untuk produk ini.'])
                : $exception;
        }
    }

    /**
     * Terbitkan foto. Aman diulang, karena foto yang sudah terbit dilewati.
     */
    public function approve(ReviewPhoto $photo): void
    {
        DB::transaction(function () use ($photo) {
            $locked = ReviewPhoto::lockForUpdate()->findOrFail($photo->id);

            if ($locked->is_approved) {
                return;
            }

            $contents = Storage::disk(ReviewPhoto::WAITING_DISK)->get($locked->path)
                ?? throw ValidationException::withMessages(['photo' => 'Berkas foto ini tidak ditemukan. Hapus fotonya.']);

            if (! Storage::disk(ReviewPhoto::PUBLIC_DISK)->put($locked->path, $contents)) {
                throw ValidationException::withMessages(['photo' => 'Foto gagal dipindahkan ke toko. Coba lagi.']);
            }

            $locked->update(['is_approved' => true]);
        });

        Storage::disk(ReviewPhoto::WAITING_DISK)->delete($photo->path);
    }

    public function delete(ReviewPhoto $photo): void
    {
        $photo->delete();
        $this->deleteFiles(collect([$photo]));
    }

    /**
     * Hapus berkasnya saja. Barisnya ikut terhapus bersama ulasan, produk, atau penggunanya.
     *
     * @param  Collection<int, ReviewPhoto>  $photos
     */
    public function deleteFiles(Collection $photos): void
    {
        $paths = $photos->pluck('path')->all();

        // Dari kedua disk, karena foto bisa saja baru disetujui saat dihapus.
        Storage::disk(ReviewPhoto::WAITING_DISK)->delete($paths);
        Storage::disk(ReviewPhoto::PUBLIC_DISK)->delete($paths);
    }
}
