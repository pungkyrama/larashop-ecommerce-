<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Akun demo untuk mengisi formulir masuk sekali klik. Aktif di komputer pengembangan, dan di server jika DEMO_LOGIN=true.
 *
 * Sandinya dibaca dari storage/app/private/demo-login.json, yang tidak ikut Git. Tanpa berkas itu, formulir masuk tetap biasa.
 *
 * Dengan DEMO_LOGIN=true akunnya dipakai bersama oleh siapa saja, jadi dibatasi oleh middleware ProtectSharedDemo.
 */
class DemoLogin
{
    public const FILE = 'demo-login.json';

    /**
     * Alamat email data contoh. Tidak ada orang yang bisa menerima surat di sini.
     */
    public const SAMPLE_DOMAINS = ['larashop.test', 'example.com'];

    /**
     * Menyala selama admin demo membuka panel, supaya data pelanggan sungguhan tidak ikut terbaca.
     */
    public bool $sampleDataOnly = false;

    /**
     * @var array<string, array{email:string, password:string}>|null
     */
    private ?array $accounts = null;

    /**
     * @return array{email:string, password:string}|null
     */
    public function for(string $role): ?array
    {
        return app()->isLocal() || $this->isPublic() ? $this->accounts()[$role] ?? null : null;
    }

    public function isPublic(): bool
    {
        return (bool) config('shop.demo_login');
    }

    public function isShared(?User $user): bool
    {
        return $user !== null && $this->isPublic() && in_array($user->email, $this->emails(), true);
    }

    /**
     * @return list<string>
     */
    public function emails(): array
    {
        return array_column($this->accounts(), 'email');
    }

    public static function isSample(string $email): bool
    {
        return Str::endsWith(Str::lower($email), array_map(fn (string $domain) => "@{$domain}", self::SAMPLE_DOMAINS));
    }

    /**
     * @return array<string, array{email:string, password:string}>
     */
    private function accounts(): array
    {
        return $this->accounts ??= Storage::disk('local')->json(self::FILE) ?? [];
    }
}
