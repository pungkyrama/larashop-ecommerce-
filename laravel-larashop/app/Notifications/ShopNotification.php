<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Pemberitahuan di dalam toko dan panel. Disimpan langsung bersama perubahannya, tanpa antrean, email, atau layanan luar.
 */
class ShopNotification extends Notification
{
    /**
     * Tempat tampilnya, disimpan di kolom type. Petugas bisa masuk ke toko juga, jadi keduanya tidak boleh bercampur.
     */
    public const SHOP = 'shop';

    public const PANEL = 'panel';

    /**
     * @param  string  $place  SHOP atau PANEL
     * @param  string  $path  alamat halaman terkait, misalnya /orders/12. Halaman itu tetap memeriksa izinnya sendiri.
     */
    public function __construct(public string $place, public string $title, public string $body, public string $path) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->place;
    }

    /**
     * @return array{title:string, body:string, path:string}
     */
    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'path' => $this->path];
    }
}
