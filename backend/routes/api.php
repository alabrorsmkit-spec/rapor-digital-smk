<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\KonteksLoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — semua rute di sini berada di bawah prefix /api/v1
| (diatur lewat apiPrefix di bootstrap/app.php).
|--------------------------------------------------------------------------
*/

Route::get('/health', HealthController::class)->name('health');

// Publik — dropdown halaman login & login itu sendiri (Bab 8.1)
Route::get('/konteks-login', KonteksLoginController::class)->name('konteks-login');
Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');

// Wajib token Sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
});
