<?php

namespace App\Http\Controllers\Concerns;

use App\Services\SmallPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Helper upload file ke disk "public" (storage/app/public).
 */
trait HandlesUploads
{
    /**
     * Simpan file baru (jika ada) dan hapus file lama.
     * Return path file yang harus disimpan ke database.
     */
    protected function uploadFile(Request $request, string $field, string $folder, ?string $oldPath = null): ?string
    {
        if (! $request->hasFile($field)) {
            return $oldPath;
        }

        $this->deleteFile($oldPath);

        $path = $request->file($field)->store($folder, 'public');
        SmallPhoto::make($path);

        return $path;
    }

    protected function deleteFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
            SmallPhoto::delete($path);
        }
    }
}
