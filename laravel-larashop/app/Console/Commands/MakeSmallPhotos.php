<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Category;
use App\Services\SmallPhoto;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('photos:small')]
#[Description('Buat salinan kecil foto kategori dan banner yang belum ada, dan hapus salinan yang tidak terpakai')]
class MakeSmallPhotos extends Command
{
    public function handle(): int
    {
        $disk = Storage::disk('public');
        $photos = Category::pluck('image')->concat(Banner::pluck('image'))
            ->filter(fn (?string $path) => $path && ! str_starts_with($path, 'http'));

        $made = $photos
            ->reject(fn (string $path) => $disk->exists(SmallPhoto::path($path)))
            ->filter(fn (string $path) => SmallPhoto::make($path))
            ->count();

        $unused = collect($disk->allFiles(SmallPhoto::FOLDER))->diff($photos->map(SmallPhoto::path(...)));
        $disk->delete($unused->all());

        $this->components->info("{$made} salinan dibuat, {$unused->count()} salinan lama dihapus, dari {$photos->count()} foto.");

        return self::SUCCESS;
    }
}
