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
    private const WIDTHS = ['categories' => 240, 'banners' => 720];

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
        $folder = Str::before($path, '/');
        $width = self::WIDTHS[$folder] ?? null;
        $contents = $width ? Storage::disk('public')->get($path) : null;
        $size = $contents ? @getimagesizefromstring($contents) : false;
        $image = $size && $size[0] > $width ? self::open($contents, $size) : null;

        if (! $image) {
            return false;
        }

        // Foto hero tertutup lapisan gelap, jadi mutunya boleh lebih rendah
        [$image, $quality] = $folder === 'banners' ? [self::portrait($image), 55] : [$image, 78];

        ob_start();
        imagewebp(self::resize($image, min($width, imagesx($image))), null, $quality);

        return Storage::disk('public')->put(self::path($path), ob_get_clean());
    }

    /**
     * Versi JPEG untuk pratinjau tautan, karena tidak semua aplikasi pesan bisa membaca WebP.
     * Return null jika foto tidak ada atau tidak bisa dibaca.
     */
    public static function jpeg(string $path): ?string
    {
        $contents = Storage::disk('public')->get($path);
        $size = $contents ? @getimagesizefromstring($contents) : false;
        $image = $size ? self::open($contents, $size) : null;

        if (! $image) {
            return null;
        }

        $photo = self::resize($image, min(imagesx($image), 1200));
        $canvas = imagecreatetruecolor(imagesx($photo), imagesy($photo));

        // JPEG tidak mengenal transparan, jadi latarnya putih
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $photo, 0, 0, 0, 0, imagesx($photo), imagesy($photo));

        ob_start();
        imagejpeg($canvas, null, 80);

        return ob_get_clean();
    }

    /**
     * Versi WebP yang digambar ulang. Catatan di berkas asli, misalnya lokasi pengambilan foto, tidak ikut.
     * Return null jika foto tidak bisa dibaca atau terlalu besar.
     */
    public static function redraw(string $contents, int $maxWidth): ?string
    {
        $size = @getimagesizefromstring($contents);
        $image = $size ? self::open($contents, $size) : null;

        if (! $image) {
            return null;
        }

        ob_start();
        imagewebp(self::resize($image, min($maxWidth, imagesx($image))), null, 80);

        return ob_get_clean();
    }

    public static function delete(string $path): void
    {
        Storage::disk('public')->delete(self::path($path));
    }

    /**
     * @param  array<int|string, mixed>  $size  hasil getimagesizefromstring
     */
    private static function open(string $contents, array $size): ?GdImage
    {
        $image = $size[0] * $size[1] > self::MAX_PIXELS ? false : @imagecreatefromstring($contents);

        if (! $image) {
            return null;
        }

        return $size[2] === IMAGETYPE_JPEG ? self::upright($image, $contents) : $image;
    }

    /**
     * Potongan tegak 9:16 untuk hero di ponsel. Pada layar lebar tulisan ada di kiri,
     * jadi objek foto diharapkan di kanan dan potongannya diambil agak ke kanan.
     */
    private static function portrait(GdImage $image): GdImage
    {
        $height = imagesy($image);
        $width = min(imagesx($image), (int) round($height * 9 / 16));

        return imagecrop($image, [
            'x' => (int) round((imagesx($image) - $width) * 0.7),
            'y' => 0,
            'width' => $width,
            'height' => $height,
        ]);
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
