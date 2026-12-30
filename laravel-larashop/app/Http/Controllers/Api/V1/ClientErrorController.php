<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mencatat galat JavaScript dari browser pengunjung. Data pribadi disamarkan sebelum ditulis.
 */
class ClientErrorController extends Controller
{
    private const PRIVATE_DATA = [
        '~[\w.+-]+@[\w-]+(\.[\w-]+)+~' => '[email]',
        '~\b\d+\|\w{20,}~' => '[token]',
        '~\+?\d[\d -]{7,}\d~' => '[nomor]',
        '~\?[^\s:)]*~' => '',
    ];

    public function __invoke(Request $request): Response
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:500'],
            'stack' => ['nullable', 'string', 'max:3000'],
            'path' => ['required', 'string', 'max:255'],
        ]);

        Log::channel('storefront')->error($this->clean($data['message']), [
            'path' => $this->clean($data['path']),
            'browser' => Str::limit((string) $request->userAgent(), 200),
            'stack' => $this->clean($data['stack'] ?? ''),
        ]);

        return response()->noContent();
    }

    private function clean(string $text): string
    {
        return preg_replace(array_keys(self::PRIVATE_DATA), array_values(self::PRIVATE_DATA), $text);
    }
}
