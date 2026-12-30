<?php

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'app.url' => 'http://api.test',
        'shop.frontend_url' => 'https://toko.test',
        'shop.storefront_index' => base_path('../react-larashop/index.html'),
    ]);

    $this->category = Category::factory()->create(['name' => 'Elektronik', 'description' => 'Audio dan kabel.']);
    $this->brand = Brand::factory()->create(['name' => 'Sonar']);
    $this->product = Product::factory()->for($this->category)->for($this->brand)->create([
        'name' => 'Teko Listrik',
        'description' => "Teko hemat daya.\nSpesifikasi:\n• 1 liter",
        'price' => 150000,
        'stock' => 3,
        'thumbnail' => null,
    ]);
});

function structuredData(string $html): array
{
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $match);

    return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
}

test('product page contains title, description and product data without JavaScript', function () {
    Review::factory()->for($this->product)->for(User::factory()->customer())->create(['rating' => 4, 'is_approved' => true]);
    Review::factory()->for($this->product)->for(User::factory()->customer())->create(['rating' => 1, 'is_approved' => false]);

    $response = $this->get('/toko/products/teko-listrik?utm_source=wa')
        ->assertOk()
        ->assertSee('<title>Teko Listrik - '.config('app.name').'</title>', false)
        ->assertSee('<meta name="description" content="Teko hemat daya." />', false)
        ->assertSee('<link rel="canonical" href="https://toko.test/products/teko-listrik" />', false)
        ->assertSee('<div id="root"></div>', false)
        ->assertDontSee('noindex');

    expect(substr_count($response->getContent(), '<title>'))->toBe(1);
    expect(structuredData($response->getContent()))->toMatchArray([
        '@type' => 'Product',
        'name' => 'Teko Listrik',
        'brand' => ['@type' => 'Brand', 'name' => 'Sonar'],
        'offers' => [
            '@type' => 'Offer',
            'price' => 150000,
            'url' => 'https://toko.test/products/teko-listrik',
            'priceCurrency' => 'IDR',
            'availability' => 'https://schema.org/InStock',
        ],
        'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => 4, 'reviewCount' => 1],
    ]);
});

test('sold out product without reviews has no rating', function () {
    $this->product->update(['stock' => 0]);

    $data = structuredData($this->get('/toko/products/teko-listrik')->getContent());

    expect($data['offers']['availability'])->toBe('https://schema.org/OutOfStock');
    expect($data)->not->toHaveKey('aggregateRating');
});

test('product with variants shows its price range', function () {
    ProductVariant::factory()->for($this->product)->options(Ukuran: 'M')->create(['price' => 120000, 'stock' => 0]);
    ProductVariant::factory()->for($this->product)->options(Ukuran: 'L')->create(['price' => 180000, 'stock' => 2]);

    expect(structuredData($this->get('/toko/products/teko-listrik')->getContent())['offers'])->toBe([
        '@type' => 'AggregateOffer',
        'lowPrice' => 120000,
        'highPrice' => 180000,
        'url' => 'https://toko.test/products/teko-listrik',
        'priceCurrency' => 'IDR',
        'availability' => 'https://schema.org/InStock',
    ]);
});

test('product text cannot break out of the HTML', function () {
    $text = '</script><script>alert(1)</script>" onload="x $1 \\0';
    $product = Product::factory()->for($this->category)->create(['name' => "Lampu {$text}", 'description' => $text]);

    $html = $this->get("/toko/products/{$product->slug}")->assertOk()->getContent();

    expect($html)->not->toContain('<script>alert(1)')->not->toContain('" onload="x');
    expect(structuredData($html)['name'])->toBe("Lampu {$text}");
});

test('unknown pages and inactive products answer 404 and stay out of search results', function (string $path) {
    Product::factory()->for($this->category)->create(['name' => 'Rahasia', 'is_active' => false]);

    $this->get("/toko/{$path}")
        ->assertNotFound()
        ->assertSee('<meta name="robots" content="noindex" />', false)
        ->assertSee('<div id="root"></div>', false)
        ->assertDontSee('Rahasia')
        ->assertDontSee('canonical');
})->with(['products/tidak-ada', 'products/rahasia', 'products/a/b', 'tidak-ada', 'orders/1/2']);

test('personal pages stay out of search results and never repeat the reset token', function (string $path) {
    $this->get("/toko/{$path}?token=rahasia123&email=a@b.test")
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex" />', false)
        ->assertDontSee('rahasia123')
        ->assertDontSee('a@b.test');
})->with(['cart', 'checkout', 'orders', 'orders/12', 'wishlist', 'notifications', 'account', 'account/addresses', 'login', 'register', 'forgot-password', 'reset-password']);

test('catalog lists only plain, category and brand pages in search results', function (string $query, ?string $canonical, string $title) {
    Product::factory()->count(12)->for($this->category)->create(['brand_id' => null]);

    $response = $this->get("/toko/products{$query}")->assertOk()->assertSee('<title>'.e($title).' - ', false);

    $canonical !== null
        ? $response->assertSee('<link rel="canonical" href="'.e("https://toko.test/products{$canonical}").'" />', false)->assertDontSee('noindex')
        : $response->assertSee('noindex')->assertDontSee('canonical');
})->with([
    'all' => ['', '', 'Semua produk'],
    'sorted' => ['?sort=price_asc&utm_source=wa', '', 'Semua produk'],
    'second page' => ['?page=2', '?page=2', 'Semua produk, halaman 2'],
    'page past the end' => ['?page=3', null, 'Semua produk, halaman 3'],
    'category' => ['?category=elektronik', '?category=elektronik', 'Elektronik'],
    'category page' => ['?page=2&category=elektronik', '?category=elektronik&page=2', 'Elektronik, halaman 2'],
    'brand' => ['?brand=sonar', '?brand=sonar', 'Sonar'],
    'category and brand' => ['?category=elektronik&brand=sonar', null, 'Elektronik'],
    'unknown category' => ['?category=tidak-ada', null, 'Semua produk'],
    'search' => ['?search=teko', null, 'Hasil pencarian "teko"'],
    'featured' => ['?featured=1', null, 'Produk unggulan'],
    'array instead of text' => ['?category[]=elektronik&page[]=2', '', 'Semua produk'],
]);

test('category description is used for its page', function () {
    $this->get('/toko/products?category=elektronik')
        ->assertSee('content="Audio dan kabel. Lihat harga, stok, dan ulasan 1 produk Elektronik di '.config('app.name').'."', false);
});

test('sitemap lists active products and only categories and brands that have them', function () {
    Product::factory()->for($this->category)->create(['name' => 'Rahasia', 'is_active' => false]);
    Category::factory()->create(['name' => 'Kosong']);
    Brand::factory()->create(['name' => 'Merek Kosong']);

    $response = $this->get('/toko/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    $urls = array_map(fn ($url) => (string) $url->loc, iterator_to_array(simplexml_load_string($response->getContent())->url, false));

    expect($urls)->toBe([
        'https://toko.test/',
        'https://toko.test/products',
        'https://toko.test/products?category=elektronik',
        'https://toko.test/products?brand=sonar',
        'https://toko.test/syarat-ketentuan',
        'https://toko.test/kebijakan-privasi',
        'https://toko.test/kredit-foto',
        'https://toko.test/products/teko-listrik',
    ]);

    foreach ($urls as $url) {
        $this->get('/toko'.substr($url, strlen('https://toko.test')))->assertOk()->assertSee('rel="canonical" href="'.e($url).'"', false);
    }
});

test('robots file points to the sitemap and keeps the API readable', function () {
    $this->get('/toko/robots.txt')->assertOk()
        ->assertSee('Sitemap: https://toko.test/sitemap.xml')
        ->assertDontSee('/api');
});

test('store pages do not set cookies', function () {
    foreach (['', '/products', '/sitemap.xml'] as $path) {
        expect($this->get("/toko{$path}")->assertOk()->headers->getCookies())->toBe([]);
    }
});

test('product photo is shared as JPEG', function () {
    Storage::fake('public');
    $photo = imagecreatetruecolor(40, 30);
    imagesavealpha($photo, true);
    imagefill($photo, 0, 0, imagecolorallocatealpha($photo, 0, 0, 0, 127));
    ob_start();
    imagewebp($photo);
    Storage::disk('public')->put('products/teko.webp', ob_get_clean());
    $this->product->update(['thumbnail' => 'products/teko.webp']);

    preg_match('~property="og:image" content="([^"]+)"~', $this->get('/toko/products/teko-listrik')->getContent(), $match);
    expect($match[1])->toStartWith('http://api.test/toko/share/teko-listrik.jpg?v=');

    $response = $this->get(substr($match[1], strlen('http://api.test')))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    $jpeg = imagecreatefromstring($response->getContent());

    expect([imagesx($jpeg), imagesy($jpeg)])->toBe([40, 30]);
    expect(imagecolorat($jpeg, 5, 5) & 0xFF)->toBeGreaterThan(250); // transparan menjadi putih
});

test('missing photo falls back to the store image', function () {
    $this->get('/toko/products/teko-listrik')->assertSee('property="og:image" content="https://toko.test/share.png"', false);
    $this->get('/toko/share/teko-listrik.jpg')->assertNotFound();
    $this->get('/toko/share/tidak-ada.jpg')->assertNotFound();
});

test('missing store build gives a clear message', function () {
    config(['shop.storefront_index' => base_path('tidak-ada.html')]);

    $this->get('/toko')->assertServiceUnavailable();
});

test('home page contains the first banner photo and the same banners as the API', function () {
    Banner::create(['title' => 'Kedua', 'image' => 'banners/dua.webp', 'sort_order' => 2, 'is_active' => true]);
    Banner::create(['title' => '</script><script>alert(1)', 'image' => 'banners/satu.webp', 'link' => '/products?category=elektronik', 'sort_order' => 1, 'is_active' => true]);
    Banner::create(['title' => 'Mati', 'image' => 'banners/mati.webp', 'sort_order' => 0, 'is_active' => false]);

    $html = $this->get('/toko')->assertOk()
        ->assertSee('<div id="root"><div class="hero">', false)
        ->assertSee('banners/satu.webp" alt="" fetchpriority="high"', false)
        ->assertDontSee('<script>alert(1)', false)
        ->assertDontSee('mati.webp')
        ->getContent();

    preg_match("~window\.storeBanners = JSON\.parse\('(.*?)'\)~", $html, $match);
    $banners = json_decode(json_decode('"'.$match[1].'"'), true, flags: JSON_THROW_ON_ERROR);
    expect($banners)->toBe($this->getJson('/api/v1/banners')->json());
});

test('home page shows the slide text and one product of its category before JavaScript', function () {
    $category = Category::factory()->create(['name' => 'Olahraga', 'slug' => 'olahraga']);
    Banner::create(['title' => 'Siap Bergerak', 'subtitle' => 'Untuk setiap hari', 'image' => 'banners/satu.webp', 'link' => '/products?category=olahraga', 'sort_order' => 1, 'is_active' => true]);
    $product = fn (array $data) => Product::factory()->create(['category_id' => $category->id, 'is_featured' => true, 'stock' => 5, ...$data]);
    $product(['name' => 'Matras Lama', 'created_at' => now()->subDays(2)]);
    $product(['name' => 'Raket Karbon', 'slug' => 'raket-karbon', 'price' => 125000, 'created_at' => now()->subDay()]);
    $product(['name' => 'Bola Habis', 'stock' => 0]);
    $product(['name' => 'Sepeda Nonaktif', 'is_active' => false]);
    $product(['name' => 'Bukan Unggulan', 'is_featured' => false]);

    $this->getJson('/api/v1/banners')->assertOk()
        ->assertJsonPath('data.0.category', ['name' => 'Olahraga', 'slug' => 'olahraga'])
        ->assertJsonPath('data.0.product.slug', 'raket-karbon')
        ->assertJsonPath('data.0.product.has_variants', false);

    $this->get('/toko')->assertOk()->assertSeeInOrder(['Olahraga', 'Siap Bergerak', 'Untuk setiap hari', 'href="/products/raket-karbon"', 'Rp 125.000'], false)
        ->assertDontSee('Matras Lama')->assertDontSee('Bola Habis')->assertDontSee('Sepeda Nonaktif')->assertDontSee('Bukan Unggulan');
});

test('banner without a category link has no product', function (?string $link) {
    Category::factory()->create(['slug' => 'mati', 'is_active' => false]);
    Banner::create(['title' => 'Promo', 'image' => 'banners/satu.webp', 'link' => $link, 'sort_order' => 1, 'is_active' => true]);

    $this->getJson('/api/v1/banners')->assertOk()->assertJsonPath('data.0.category', null)->assertJsonPath('data.0.product', null);
    $this->get('/toko')->assertOk()->assertSee('Promo');
})->with([null, '/products', '/products?category[]=a', '/products?category=mati', '/products?category=tidak-ada']);

test('home page still opens when there is no banner', function () {
    $this->get('/toko')->assertOk()
        ->assertDontSee('class="hero"', false)
        ->assertSee('window.storeBanners', false);
});

test('only the home page carries banners', function () {
    Banner::create(['title' => 'Promo', 'image' => 'banners/satu.webp', 'sort_order' => 1, 'is_active' => true]);

    $this->get('/toko/products')->assertOk()->assertSee('<div id="root"></div>', false)->assertDontSee('storeBanners');
});

test('information pages are public and listed in the sitemap', function (string $path, string $title) {
    config(['shop.frontend_url' => 'https://toko.test']);

    $this->get("/toko/{$path}")->assertOk()
        ->assertSee("<title>{$title} - ", false)
        ->assertSee("<link rel=\"canonical\" href=\"https://toko.test/{$path}\" />", false);
    $this->get('/toko/sitemap.xml')->assertOk()->assertSee("<loc>https://toko.test/{$path}</loc>", false);
})->with([
    ['syarat-ketentuan', 'Syarat dan Ketentuan'],
    ['kebijakan-privasi', 'Kebijakan Privasi'],
    ['kredit-foto', 'Kredit Foto'],
]);
