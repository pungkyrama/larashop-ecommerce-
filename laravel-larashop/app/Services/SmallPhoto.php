<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Salinan kecil foto untuk tempat yang tidak butuh ukuran penuh, disimpan di folder "small" pada disk public.
 * Jika salinannya tidak ada, foto asli tetap dipakai.
 */
class SmallPhoto
{
    public const FOLDER = 'small';

    /**
     * Lebar dalam piksel per folder, cukup tajam untuk layar ponsel yang rapat.
     */
    private const WIDTHS = ['categories' => 120, 'banners' => 960];

    /**
     * Foto yang lebih besar dilewati karena bisa menghabiskan memori server.
     */
    private const MAX_PIXELS = 20_000_000;

    public static function url(string $path): string
    {
        $disk = Storage::disk('public');

        return $disk->url($disk->exists(self::path($path)) ? self::path($path) : $path);
    }

    public static function path(string $path): string
    {
        return self::FOLDER.'/'.Str::beforeLast($path, '.').'.webp';
    }

    /**
     * Return false jika salinan tidak diperlukan atau foto tidak bisa dibaca.
     */
    public static function make(string $path): bool
    {
        $width = self::WIDTHS[Str::before($path, '/')] ?? null;
        $contents = $width ? Storage::disk('public')->get($path) : null;
        $size = $contents ? @getimagesizefromstring($contents) : false;

        if (! $size || $size[0] <= $width || $size[0] * $size[1] > self::MAX_PIXELS) {
            return false;
        }

        $image = @imagecreatefromstring($contents);

        if (! $image) {
            return false;
        }

        $small = self::resize($size[2] === IMAGETYPE_JPEG ? self::upright($image, $contents) : $image, $width);

        ob_start();
        imagewebp($small, null, 78);

        return Storage::disk('public')->put(self::path($path), ob_get_clean());
    }

    public static function delete(string $path): void
    {
        Storage::disk('public')->delete(self::path($path));
    }

    private static function resize(GdImage $image, int $width): GdImage
    {
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
        $small = imagecreatetruecolor($width, $height);

        // Bagian transparan tetap transparan
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $small;
    }

    /**
     * Foto ponsel sering tersimpan miring dengan catatan arah di EXIF. Catatan itu hilang di salinan, jadi fotonya diputar.
     */
    private static function upright(GdImage $image, string $contents): GdImage
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data('data://image/jpeg;base64,'.base64_encode($contents)) : false;
        $angle = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
