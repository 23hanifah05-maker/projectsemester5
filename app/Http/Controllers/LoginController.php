<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Helpers\Audit;

class LoginController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        // Cari pengguna berdasarkan username di database
        $user = User::where('username', $request->username)->first();

        // Periksa password yang sudah di-hash
        if ($user && Hash::check($request->password, $user->password)) {

            // Login pengguna
            Auth::login($user);

            // Perbarui session untuk keamanan
            $request->session()->regenerate();

            // Catat aktivitas login berhasil
            Audit::catat('Login ke sistem', 'Autentikasi');

            return redirect()->route('dashboard');
        }

        // Catat aktivitas login gagal
        Audit::catatGagal(
            'Gagal login ke sistem (username atau password salah)',
            'Autentikasi',
            $request->username
        );

        return back()
            ->withInput($request->only('username'))
            ->with('error', 'Username atau password salah.');
    }

    public function logout(Request $request)
    {
        // Catat aktivitas logout
        Audit::catat('Logout dari sistem', 'Autentikasi');

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
