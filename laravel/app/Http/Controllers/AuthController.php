<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            AuditLog::record('login', 'User login: ' . auth()->user()->name);
            return redirect()->intended('/dashboard');
        }

        return back()->withErrors(['email' => 'Kredensial salah.'])->onlyInput('email');
    }

    public function demoLogin(string $role)
    {
        $email = $role === 'admin' ? 'admin@contoh.com' : 'kasir@contoh.com';
        $user = \App\Models\User::where('email', $email)->first();
        if ($user) {
            Auth::login($user);
            request()->session()->regenerate();
            return redirect('/dashboard');
        }
        return redirect('/login');
    }

    public function logout(Request $request)
    {
        AuditLog::record('logout', 'User logout: ' . (auth()->user()->name ?? '-'));
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}