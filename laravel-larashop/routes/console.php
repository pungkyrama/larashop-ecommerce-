<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Toko contoh: tanggal data contoh ikut maju, supaya dashboard 7 hari tidak kosong
Schedule::command('demo:advance-dates')->dailyAt('00:10')->when(fn () => config('shop.demo_login'));

Schedule::command('shop:backup')->dailyAt('02:00')->environments('production')->withoutOverlapping(120);
