<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleSocialiteController extends Controller
{
    /**
     * Redirect ke Google untuk login.
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle callback dari Google.
     */
    public function handleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Exception $e) {
            return redirect('/login')->with('error', 'Gagal login dengan Google. Silakan coba lagi.');
        }

        // Cari user berdasarkan email
        $user = User::where('email', $googleUser->email)->first();

        // Cek apakah email terdaftar
        if (!$user) {
            return redirect('/login')->with('error', 'Email tidak terdaftar dalam sistem.');
        }

        // Cek role: hanya admin dan super_admin yang boleh login via Google
        if (!in_array($user->role, ['admin', 'super_admin'])) {
            return redirect('/login')->with('error', 'Anda tidak memiliki akses sebagai admin.');
        }

        // Cek apakah user aktif
        if (!$user->is_active) {
            return redirect('/login')->with('error', 'Akun Anda dinonaktifkan. Silakan hubungi administrator.');
        }

        // Login user
        Auth::login($user, true);

        // Regenerate session untuk keamanan
        request()->session()->regenerate();

        // Redirect berdasarkan role
        if ($user->role === 'super_admin') {
            return redirect()->intended(route('superadmin.dashboard'));
        } else {
            return redirect()->intended(route('admin.dashboard'));
        }
    }
}
