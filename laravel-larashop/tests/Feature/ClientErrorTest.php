<?php

use Illuminate\Support\Facades\Log;

it('logs the error from the browser without personal data', function () {
    Log::shouldReceive('channel')->once()->with('storefront')->andReturnSelf();
    Log::shouldReceive('error')->once()->withArgs(fn (string $message, array $context) => $message === 'Gagal untuk [email] dan [nomor]'
        && $context['path'] === '/reset-password'
        && $context['stack'] === 'at a (/assets/index-Ab1.js:1:123456) [token]');

    $this->postJson('/api/v1/client-errors', [
        'message' => 'Gagal untuk sari@contoh.test dan 0812-3456-7890',
        'path' => '/reset-password?token=abc&email=sari@contoh.test',
        'stack' => 'at a (/assets/index-Ab1.js:1:123456) 12|abcdefghijklmnopqrstuvwxyz',
    ])->assertNoContent();
});

it('returns 422 when the message is missing or too long', function (?string $message) {
    Log::shouldReceive('channel')->never();

    $this->postJson('/api/v1/client-errors', ['message' => $message, 'path' => '/'])
        ->assertUnprocessable()->assertJsonValidationErrorFor('message');
})->with(['missing' => null, 'too long' => str_repeat('a', 501)]);

it('returns 429 after 20 reports in one minute', function () {
    Log::shouldReceive('channel->error');

    foreach (range(1, 20) as $ignored) {
        $this->postJson('/api/v1/client-errors', ['message' => 'x', 'path' => '/'])->assertNoContent();
    }

    $this->postJson('/api/v1/client-errors', ['message' => 'x', 'path' => '/'])->assertTooManyRequests();
});
