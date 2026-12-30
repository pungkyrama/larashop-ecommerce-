<?php

namespace App\Console\Commands;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ReviewPhoto;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('demo:refresh {--force : Jalankan tanpa bertanya}')]
#[Description('Hapus semua data toko, lalu isi dengan data contoh yang baru')]
class RefreshDemoData extends Command
{
    /**
     * Urutan hapus: tabel yang merujuk lebih dulu.
     */
    private const TABLES = [
        'stock_movements', 'cart_merges', 'order_status_histories', 'shipments', 'payments', 'payment_attempts', 'coupon_user', 'order_return_items', 'order_returns', 'order_items', 'orders', 'review_photos', 'reviews', 'wishlists',
        'cart_items', 'carts', 'product_tag', 'product_variants', 'product_images', 'products', 'brands', 'tags', 'categories', 'coupons',
        'banners', 'couriers', 'addresses', 'personal_access_tokens', 'profiles', 'notifications',
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->components->error('Perintah ini menghapus data dan tidak boleh dijalankan di production.');

            return self::FAILURE;
        }

        if ($missing = CatalogSeeder::missingAssets()) {
            $this->components->error('Foto contoh belum lengkap: '.implode(', ', $missing));

            return self::FAILURE;
        }

        $this->showWhatWillBeDeleted();

        if (! $this->option('force') && ! $this->confirm('Hapus semua data di atas dan isi dengan data contoh?')) {
            $this->components->warn('Dibatalkan. Tidak ada yang berubah.');

            return self::FAILURE;
        }

        // Semua berhasil atau semua batal. TRUNCATE tidak dipakai karena di MySQL tidak bisa dibatalkan.
        DB::transaction(function () {
            foreach (self::TABLES as $table) {
                DB::table($table)->delete();
            }

            $this->otherUsers()->delete();
            $this->laravel->make(DatabaseSeeder::class)->setContainer($this->laravel)->setCommand($this)->__invoke();
        });

        $deleted = $this->deleteUnusedPhotos();

        $this->components->info(sprintf(
            'Selesai: %d produk, %d pesanan, %d pengguna. %d foto lama dihapus.',
            Product::count(), DB::table('orders')->count(), User::count(), $deleted,
        ));

        return self::SUCCESS;
    }

    private function showWhatWillBeDeleted(): void
    {
        $this->components->info('Database: '.DB::connection()->getDatabaseName());

        foreach (self::TABLES as $table) {
            if ($count = DB::table($table)->count()) {
                $this->components->twoColumnDetail($table, (string) $count);
            }
        }

        $this->components->twoColumnDetail('users (selain akun login)', (string) $this->otherUsers()->count());

        $unknown = $this->otherUsers()->whereNotLike('email', '%@example.%')->pluck('email');
        if ($unknown->isNotEmpty()) {
            $this->components->warn('Akun di luar pola contoh yang ikut terhapus: '.$unknown->implode(', '));
        }

        $proofs = Payment::whereNotNull('proof')->whereNotLike('proof', 'payments/contoh-bukti-%')->count();
        if ($proofs) {
            $this->components->warn("Ada {$proofs} bukti transfer dari luar data contoh.");
        }
    }

    private function otherUsers()
    {
        return User::whereNotIn('email', array_keys(UserSeeder::LOGIN_ACCOUNTS));
    }

    /**
     * Avatar tidak disentuh.
     */
    private function deleteUnusedPhotos(): int
    {
        $disk = Storage::disk('public');
        $used = Product::pluck('thumbnail')
            ->concat(ProductImage::pluck('path'))
            ->concat(Category::pluck('image'))
            ->concat(Banner::pluck('image'));

        $unused = collect(['products', 'categories', 'banners'])
            ->flatMap(fn (string $folder) => $disk->allFiles($folder))
            ->diff($used);

        $disk->delete($unused->all());

        return $unused->count() + $this->deleteUnusedReviewPhotos();
    }

    /**
     * Foto yang menunggu persetujuan ada di disk privat, yang sudah tampil di disk public.
     */
    private function deleteUnusedReviewPhotos(): int
    {
        $count = 0;

        foreach ([false, true] as $isApproved) {
            $disk = Storage::disk((new ReviewPhoto(['is_approved' => $isApproved]))->disk());
            $unused = array_diff($disk->allFiles(ReviewPhoto::FOLDER), ReviewPhoto::where('is_approved', $isApproved)->pluck('path')->all());
            $disk->delete($unused);
            $count += count($unused);
        }

        return $count;
    }
}
