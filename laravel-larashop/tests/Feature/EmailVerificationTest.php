<?php

use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('registration queues the verification email instead of sending it during the request', function () {
    Queue::fake();

    $this->postJson('/api/v1/register', [
        'name' => 'Sari Pembeli',
        'email' => 'sari@larashop.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertCreated();

    Queue::assertPushed(
        SendQueuedNotifications::class,
        fn (SendQueuedNotifications $job) => $job->notification instanceof QueuedVerifyEmail
            && $job->notifiables->first()->email === 'sari@larashop.test',
    );
});

test('queued verification email keeps the Indonesian content and a working link', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $user->sendEmailVerificationNotification();

    Notification::assertSentTo($user, QueuedVerifyEmail::class, function (QueuedVerifyEmail $notification) use ($user) {
        $mail = $notification->toMail($user);

        expect($mail->subject)->toBe('Verifikasi Alamat Email');
        $this->get($mail->actionUrl)->assertRedirect();

        return true;
    });

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});
