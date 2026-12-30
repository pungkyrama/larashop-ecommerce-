<?php

use App\Models\Banner;
use App\Models\Category;
use App\Models\User;
use App\Services\SmallPhoto;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RoleSeeder::class);
    $this->disk = Storage::disk('public');
    $this->actingAs(User::factory()->admin()->create());
});

function photoSize(string $path): array
{
    return array_slice(getimagesizefromstring(Storage::disk('public')->get($path)), 0, 2);
}

/**
 * JPEG dengan catatan arah EXIF, seperti foto dari ponsel.
 */
function jpegWithOrientation(int $width, int $height, int $orientation): string
{
    ob_start();
    imagejpeg(imagecreatetruecolor($width, $height));
    $jpeg = ob_get_clean();
    $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, $orientation, 0).pack('V', 0);

    return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($tiff) + 8)."Exif\0\0".$tiff.substr($jpeg, 2);
}

test('an uploaded banner gets an upright phone copy that follows the banner', function () {
    $data = ['title' => 'Promo', 'sort_order' => 1, 'is_active' => 1];

    $this->post(route('admin.banners.store'), [...$data, 'image' => UploadedFile::fake()->image('a.jpg', 1920, 1080)])->assertRedirect(route('admin.banners.index'));

    $banner = Banner::first();
    $first = SmallPhoto::path($banner->image);
    expect(photoSize($first))->toBe([608, 1080]);
    expect($this->getJson('/api/v1/banners')->json('data.0.image_small_url'))->toBe($this->disk->url($first));

    $this->put(route('admin.banners.update', $banner), [...$data, 'image' => UploadedFile::fake()->image('b.png', 1200, 450)])->assertRedirect(route('admin.banners.index'));

    $second = SmallPhoto::path($banner->refresh()->image);
    expect($second)->not->toBe($first);
    $this->disk->assertMissing($first)->assertExists($second);

    $this->delete(route('admin.banners.destroy', $banner));

    expect($this->disk->allFiles())->toBe([]);
});

test('the phone copy of a large banner is 720 pixels wide and shows the right side of the photo', function () {
    $image = imagecreatetruecolor(3200, 1800);
    imagefilledrectangle($image, 2000, 0, 2400, 1800, imagecolorallocate($image, 255, 0, 0));
    ob_start();
    imagejpeg($image);
    $this->disk->put('banners/lebar.jpg', ob_get_clean());
    SmallPhoto::make('banners/lebar.jpg');

    expect(photoSize('small/banners/lebar.webp'))->toBe([720, 1279]);
    $small = imagecreatefromstring($this->disk->get('small/banners/lebar.webp'));
    expect(imagecolorsforindex($small, imagecolorat($small, 360, 640))['red'])->toBeGreaterThan(200);
});

test('an uploaded category photo gets a small copy', function () {
    $this->post(route('admin.categories.store'), ['name' => 'Taman', 'is_active' => 1, 'image' => UploadedFile::fake()->image('a.png', 400, 400)])->assertRedirect(route('admin.categories.index'));

    $small = SmallPhoto::path(Category::first()->image);
    expect(photoSize($small))->toBe([240, 240]);
    expect($this->getJson('/api/v1/categories')->json('data.0.image_small_url'))->toBe($this->disk->url($small));
});

test('the original photo is used when there is no small copy', function () {
    $this->disk->put('categories/rusak.jpg', 'bukan foto');
    $this->disk->put('categories/mungil.png', UploadedFile::fake()->image('a.png', 100, 100)->getContent());

    foreach (['categories/rusak.jpg', 'categories/mungil.png', 'categories/hilang.jpg'] as $path) {
        expect(SmallPhoto::make($path))->toBeFalse();
        expect(SmallPhoto::url($path))->toBe($this->disk->url($path));
    }

    $category = Category::factory()->create(['image' => null]);
    expect($category->image_small_url)->toBe($category->image_url);

    $banner = Banner::create(['title' => 'Luar', 'image' => 'https://example.com/a.jpg', 'sort_order' => 1, 'is_active' => true]);
    expect($banner->image_small_url)->toBe('https://example.com/a.jpg');
});

test('phone photos are turned upright and transparency is kept', function () {
    $this->disk->put('banners/ponsel.jpg', jpegWithOrientation(2000, 1000, 6));
    SmallPhoto::make('banners/ponsel.jpg');
    expect(photoSize('small/banners/ponsel.webp'))->toBe([720, 1440]);

    $image = imagecreatetruecolor(400, 400);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    ob_start();
    imagepng($image);
    $this->disk->put('categories/ikon.png', ob_get_clean());
    SmallPhoto::make('categories/ikon.png');

    $small = imagecreatefromstring($this->disk->get('small/categories/ikon.webp'));
    expect(imagecolorsforindex($small, imagecolorat($small, 60, 60))['alpha'])->toBe(127);
});

test('the command adds missing copies, removes unused ones and leaves the originals alone', function () {
    $photo = UploadedFile::fake()->image('a.jpg', 400, 400)->getContent();
    $this->disk->put('categories/lama.jpg', $photo);
    $this->disk->put('small/banners/yatim.webp', 'sisa');
    Category::factory()->create(['image' => 'categories/lama.jpg']);
    Category::factory()->create(['image' => null]);

    $this->artisan('photos:small')->expectsOutputToContain('1 salinan dibuat, 1 salinan lama dihapus, dari 1 foto')->assertSuccessful();
    $this->artisan('photos:small')->expectsOutputToContain('0 salinan dibuat, 0 salinan lama dihapus, dari 1 foto')->assertSuccessful();

    expect($this->disk->allFiles())->toEqualCanonicalizing(['categories/lama.jpg', 'small/categories/lama.webp']);
    expect($this->disk->get('categories/lama.jpg'))->toBe($photo);
});
