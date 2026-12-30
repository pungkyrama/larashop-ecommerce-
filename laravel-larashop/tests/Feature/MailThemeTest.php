<?php

use App\Mail\OrderInvoiceMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Product;
use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('email buttons use white text on the brand colour', function (string $html) {
    preg_match_all('~<a [^>]*class="button[^>]*style="([^"]*)"~', $html, $buttons);

    expect($buttons[1])->not->toBeEmpty()
        ->each->toContain('background-color: #8c2f48')->toMatch('~(^|; )color: #fff~');
})->with([
    'invoice' => fn () => (new OrderInvoiceMail(placeOrder(User::factory()->create(), Product::factory()->create(['stock' => 5]))))->render(),
    'status' => fn () => (new OrderStatusUpdatedMail(placeOrder(User::factory()->create(), Product::factory()->create(['stock' => 5]))))->render(),
    'verification' => fn () => (string) (new QueuedVerifyEmail)->toMail(User::factory()->create())->render(),
]);
