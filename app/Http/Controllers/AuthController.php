<?php

namespace App\Http\Controllers;

use App\Models\TbUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('AdminEco.LoginView');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $admin = TbUser::query()
            ->where('email', $credentials['email'])
            ->where('role', 'admin')
            ->first();

        if (! $admin || ! $admin->password || ! Hash::check($credentials['password'], $admin->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->put([
            'admin_id' => $admin->getKey(),
            'admin_nama' => $admin->nama,
        ]);

        return redirect()->intended(route('user.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
