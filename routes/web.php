<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;

// ==============================
// HALAMAN AWAL
// ==============================
Route::get('/', function () {
    return redirect()->route('login');
});

// ==============================
// LOGIN
// ==============================
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->name('login.process');

// ==============================
// DASHBOARD
// ==============================
Route::get('/dashboard', function () {
    return view('dashboard');
})->name('dashboard');

// ==============================
// POLI
// ==============================
Route::get('/poli/jantung', function () {
    return view('poli.jantung');
})->name('poli.jantung');

Route::get('/poli/jiwa', function () {
    return view('poli.jiwa');
})->name('poli.jiwa');

Route::get('/poli/syaraf', function () {
    return view('poli.syaraf');
})->name('poli.syaraf');

Route::get('/poli/obgyn', function () {
    return view('poli.obgyn');
})->name('poli.obgyn');

// ==============================
// RADIOLOGI
// ==============================
Route::get('/radiologi', function () {
    return view('poli.radiologi');
})->name('radiologi');

// ==============================
// LOGOUT
// ==============================
Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');