<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\DemoLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request, DemoLogin $demoLogin): View
    {
        $demo = $demoLogin->for(Role::ADMIN);

        return view('auth.login', ['hasDemo' => $demo !== null, 'filled' => $request->boolean('demo') ? $demo : null]);
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        if ($request->user()->isCustomer()) {
            $this->logout($request);

            throw ValidationException::withMessages([
                'email' => 'Akun customer silakan login melalui aplikasi toko.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request)
    {
        $this->logout($request);

        return redirect()->route('login')->with('status', 'Anda berhasil keluar.');
    }

    protected function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
