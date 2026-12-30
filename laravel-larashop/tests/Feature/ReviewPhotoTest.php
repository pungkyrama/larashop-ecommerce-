<?php

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewPhoto;
use App\Models\Role;
use App\Models\User;
use App\Services\ReviewPhotoService;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Queue::fake();
    Storage::fake('local');
    Storage::fake('public');

    $this->customer = User::factory()->customer()->create();
    $this->staff = User::factory()->create(['role_id' => Role::where('slug', Role::STAFF)->value('id')]);
    $this->product = Product::factory()->create(['stock' => 10]);
    placeOrder($this->customer, $this->product)->update(['status' => OrderStatus::Completed]);
});

/**
 * @param  list<UploadedFile>  $photos
 */
function sendReview(array $photos)
{
    Sanctum::actingAs(test()->customer);

    return test()->postJson('/api/v1/products/'.test()->product->slug.'/reviews', ['rating' => 5, 'comment' => 'Bagus', 'photos' => $photos]);
}

/**
 * @return list<array{id:int, url:string}>
 */
function photosInStore(): array
{
    return test()->getJson('/api/v1/products/'.test()->product->slug.'/reviews')->assertOk()->json('data.0.photos');
}

function waitingPhoto(): ReviewPhoto
{
    sendReview([UploadedFile::fake()->image('foto.jpg', 60, 40)])->assertCreated();
    auth()->forgetGuards();

    return ReviewPhoto::sole();
}

test('a review photo stays private until staff approve it', function () {
    $photo = waitingPhoto();

    Storage::disk('local')->assertExists($photo->path);
    Storage::disk('public')->assertMissing($photo->path);
    expect(photosInStore())->toBe([]);

    $this->actingAs($this->staff)->patch(route('admin.review-photos.approve', $photo))->assertSessionHas('success');

    Storage::disk('local')->assertMissing($photo->path);
    Storage::disk('public')->assertExists($photo->path);
    expect(photosInStore())->toBe([['id' => $photo->id, 'url' => Storage::disk('public')->url($photo->path)]]);
});

test('approving twice keeps the photo', function () {
    $photo = waitingPhoto();

    $this->actingAs($this->staff);
    $this->patch(route('admin.review-photos.approve', $photo));
    $this->patch(route('admin.review-photos.approve', $photo))->assertSessionHas('success');

    Storage::disk('public')->assertExists($photo->path);
});

test('stored photos are redrawn without the notes from the camera', function () {
    $jpeg = UploadedFile::fake()->image('foto.jpg', 60, 40)->getContent();
    $note = "Exif\0\0GPS-RAHASIA";
    $withNote = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($note) + 2).$note.substr($jpeg, 2);

    sendReview([UploadedFile::fake()->createWithContent('foto.jpg', $withNote)])->assertCreated();
    $stored = Storage::disk('local')->get(ReviewPhoto::sole()->path);

    expect($withNote)->toContain('GPS-RAHASIA')
        ->and($stored)->not->toContain('GPS-RAHASIA')
        ->and(getimagesizefromstring($stored)['mime'])->toBe('image/webp');
});

test('large photos are made smaller', function () {
    sendReview([UploadedFile::fake()->image('lebar.jpg', 1600, 800)])->assertCreated();

    expect(array_slice(getimagesizefromstring(Storage::disk('local')->get(ReviewPhoto::sole()->path)), 0, 2))->toBe([1280, 640]);
});

test('refused files leave no review behind', function (Closure $photos, string $field) {
    sendReview($photos())->assertUnprocessable()->assertJsonValidationErrors($field);

    expect(Review::count())->toBe(0)->and(Storage::disk('local')->allFiles('reviews'))->toBe([]);
})->with([
    'not a photo' => [fn () => [UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf')], 'photos.0'],
    'too many' => [fn () => array_fill(0, 5, UploadedFile::fake()->image('foto.jpg', 10, 10)), 'photos'],
    'too heavy' => [fn () => [UploadedFile::fake()->image('foto.jpg', 10, 10)->size(6000)], 'photos.0'],
    'second photo is broken' => [fn () => [UploadedFile::fake()->image('foto.jpg', 10, 10), UploadedFile::fake()->createWithContent('rusak.png', substr(UploadedFile::fake()->image('foto.png', 10, 10)->getContent(), 0, 40))], 'photos.1'],
]);

test('a photo that cannot be copied to the store keeps waiting', function () {
    $photo = ReviewPhoto::factory()->create();
    Storage::disk('local')->put($photo->path, 'isi foto');
    Storage::set('public', Mockery::mock(Filesystem::class, ['put' => false]));

    expect(fn () => app(ReviewPhotoService::class)->approve($photo))->toThrow(ValidationException::class, 'Coba lagi')
        ->and($photo->fresh()->is_approved)->toBeFalse()
        ->and(Storage::disk('local')->exists($photo->path))->toBeTrue();
});

test('a second review sent at the same moment is refused and its photo removed', function () {
    $send = fn () => app(ReviewPhotoService::class)->submit($this->product, $this->customer, ['rating' => 5], [UploadedFile::fake()->image('foto.jpg', 20, 20)]);
    $send();

    expect($send)->toThrow(ValidationException::class, 'Anda sudah memberikan ulasan untuk produk ini.')
        ->and(Review::count())->toBe(1)
        ->and(Storage::disk('local')->allFiles('reviews'))->toHaveCount(1);
});

test('a review without photos still works', function () {
    sendReview([])->assertCreated()->assertJsonPath('message', 'Terima kasih atas ulasan Anda!')->assertJsonPath('data.photos', []);
});

test('only staff can see and moderate waiting photos', function () {
    $photo = waitingPhoto();

    $this->actingAs($this->customer);
    $this->get(route('admin.review-photos.show', $photo))->assertForbidden();
    $this->patch(route('admin.review-photos.approve', $photo))->assertForbidden();
    $this->delete(route('admin.review-photos.destroy', $photo))->assertForbidden();

    $this->actingAs($this->staff);
    $this->get(route('admin.review-photos.show', $photo))->assertOk()->assertHeader('cache-control', 'no-store, private');
    $this->get(route('admin.reviews.index', ['waiting' => 1]))->assertOk()->assertSee('Setujui')->assertSee('1<span class="sr-only"> foto menunggu persetujuan', false);
});

test('deleting removes the photo files', function (Closure $delete) {
    $photo = waitingPhoto();
    $this->actingAs(User::factory()->admin()->create());
    $this->patch(route('admin.review-photos.approve', $photo));

    $delete($photo)->assertRedirect()->assertSessionHas('success');

    expect(ReviewPhoto::count())->toBe(0);
    Storage::disk('public')->assertMissing($photo->path);
})->with([
    'the photo' => fn (ReviewPhoto $photo) => test()->delete(route('admin.review-photos.destroy', $photo)),
    'the review' => fn (ReviewPhoto $photo) => test()->delete(route('admin.reviews.destroy', $photo->review)),
    'the product' => fn (ReviewPhoto $photo) => test()->delete(route('admin.products.destroy', $photo->review->product)),
]);
