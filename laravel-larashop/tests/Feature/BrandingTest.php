<?php

test('sign-in page shows the logo and favicon', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee(asset('images/logo/larashop.svg'), false)
        ->assertSee(asset('images/logo/larashop-negative.svg'), false)
        ->assertSee(asset('favicon.svg'), false);
});

test('every logo and favicon file exists', function (string $path) {
    expect(public_path($path))->toBeFile();
    expect(filesize(public_path($path)))->toBeGreaterThan(0);
})->with([
    'images/logo/larashop.svg',
    'images/logo/larashop-negative.svg',
    'images/logo/symbol.svg',
    'images/logo/symbol-negative.svg',
    'favicon.svg',
    'favicon.ico',
    'apple-touch-icon.png',
]);
