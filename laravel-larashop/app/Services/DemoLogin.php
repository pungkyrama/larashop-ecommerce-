<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Akun demo untuk mengisi formulir masuk sekali klik. Hanya aktif di komputer pengembangan (APP_ENV=local).
 *
 * Sandinya dibaca dari storage/app/private/demo-login.json, yang tidak ikut Git. Tanpa berkas itu, formulir masuk tetap biasa.
 */
class DemoLogin
{
    public const FILE = 'demo-login.json';

    /**
     * @return array{email:string, password:string}|null
     */
    public function for(string $role): ?array
    {
        if (! app()->isLocal()) {
            return null;
        }

        return Storage::disk('local')->json(self::FILE)[$role] ?? null;
    }
}
