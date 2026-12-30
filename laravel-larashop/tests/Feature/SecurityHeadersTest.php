<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('panel, store, and API responses carry the security headers', function (string $path) {
    $this->get($path)->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
})->with(['/login', '/api/v1/categories', '/toko/robots.txt']);

test('only the store address may read the API from another site', function (string $origin, string $allowed) {
    config(['cors.allowed_origins' => ['https://toko.test']]);

    $this->get('/api/v1/categories', ['Origin' => $origin])->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', $allowed);
})->with([
    'store' => ['https://toko.test', 'https://toko.test'],
    'other site' => ['https://lain.test', 'https://toko.test'],
]);
