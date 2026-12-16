<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::user()->isAdmin()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akun administrator wajib masuk melalui URL khusus portal admin.'])
                    ->onlyInput('email');
            }

            $request->session()->regenerate();

            return redirect()->intended(route('home'));
        }

        return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
    }

    public function showAdminLogin()
    {
        return view('auth.admin-login');
    }

    public function adminLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (! Auth::user()->isAdmin()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['email' => 'Akses ditolak. Akun ini tidak memiliki hak akses Administrator.'])
                    ->onlyInput('email');
            }

            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        return back()->withErrors(['email' => 'Kredensial administrator tidak valid.'])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        if (! $request->filled('username')) {
            $seed = (string) ($request->input('name') ?: strstr((string) $request->input('email'), '@', true) ?: 'user');
            $base = strtolower((string) preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace(' ', '', $seed)));
            $base = substr($base !== '' ? $base : 'user', 0, 40);

            $candidate = $base . random_int(100, 9999);
            while (User::where('username', $candidate)->exists()) {
                $candidate = $base . random_int(1000, 99999);
            }

            $request->merge(['username' => $candidate]);
        }

        if ($request->filled('phone')) {
            $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $request->input('phone'));
            $request->merge(['phone' => $cleanPhone]);
        }

        $passwordRules = ['required', 'min:6'];
        if ($request->has('password_confirmation')) {
            $passwordRules[] = 'confirmed';
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:8', 'max:20'],
            'password' => $passwordRules,
        ], [
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi agar admin dapat menghubungi Anda.',
            'phone.min' => 'Nomor WhatsApp / HP minimal 8 digit.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => strtolower($data['username']),
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => Hash::make($data['password']),
            'role' => 'member',
            'balance' => 0,
        ]);

        Auth::login($user);

        return redirect()->route('home')->with('success', 'Selamat datang di MRZ Store!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}