<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class StoreSettingController extends Controller
{
    public function editFooter()
    {
        return view('admin.footer.edit', [
            'footer' => StoreSetting::footer(),
            'version' => StoreSetting::footerVersion(),
        ]);
    }

    public function updateFooter(Request $request)
    {
        $data = $request->validate([
            'about' => ['required', 'string', 'max:300'],
            'email' => ['nullable', 'email', 'max:100'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9 ()-]{6,19}$/'],
            'hours' => ['nullable', 'string', 'max:100'],
            'version' => ['required', 'string'],
        ], ['phone.regex' => 'Isi nomor telepon dengan angka, misalnya 0812 3456 7890.'], ['about' => 'teks perkenalan', 'hours' => 'jam layanan']);

        if ($data['version'] !== StoreSetting::footerVersion()) {
            throw ValidationException::withMessages(['version' => 'Teks footer baru saja diubah admin lain, jadi isian Anda belum disimpan. Periksa isi terbaru di bawah, lalu simpan lagi jika isian Anda yang benar.']);
        }

        StoreSetting::saveFooter(Arr::except($data, 'version'));

        return back()->with('success', 'Teks footer berhasil disimpan.');
    }
}
