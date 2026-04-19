<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $credentials['is_active'] = true;

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            // Update last login timestamp
            $user = auth()->user();
            $user->forceFill(['last_login' => now()])->save();
            
            // Tentukan halaman default sesuai permission user
            if ($user->hasRole('super_admin') || $user->can('dashboard.view')) {
                $defaultRoute = 'admin.dashboard';
            } elseif ($user->can('projects.view')) {
                $defaultRoute = 'admin.projects.index';
            } elseif ($user->can('approvals.view')) {
                $defaultRoute = 'admin.approvals.index';
            } else {
                // User tidak punya satupun permission, logout otomatis
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return back()->withErrors([
                    'email' => 'User tidak memiliki akses apapun pada sistem. Silahkan hubungi Administrator.'
                ])->onlyInput('email');
            }

            return redirect()->intended(route($defaultRoute))->with('success', 'Selamat datang!');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah logout.');
    }
}