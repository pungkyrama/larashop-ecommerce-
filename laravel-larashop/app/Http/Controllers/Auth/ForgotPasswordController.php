<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Jawabannya selalu sama, supaya orang lain tidak bisa mengecek email mana yang terdaftar.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', __('passwords.requested'));
    }
}
