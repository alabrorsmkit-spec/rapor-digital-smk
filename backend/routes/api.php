<?php

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\GuruController;
use App\Http\Controllers\Api\V1\Admin\GuruMapelKelasController;
use App\Http\Controllers\Api\V1\Admin\JurusanController;
use App\Http\Controllers\Api\V1\Admin\KelasController;
use App\Http\Controllers\Api\V1\Admin\MapelController;
use App\Http\Controllers\Api\V1\Admin\MonitoringController;
use App\Http\Controllers\Api\V1\Admin\SiswaController;
use App\Http\Controllers\Api\V1\Admin\TahunAjaranController;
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

// Admin — data master & pengaturan (Bab 8.2), hanya peran admin
Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('admin.dashboard');
    Route::get('/monitoring', MonitoringController::class)->name('admin.monitoring');

    Route::apiResource('tahun-ajaran', TahunAjaranController::class);
    Route::post('/tahun-ajaran/{tahun_ajaran}/aktifkan', [TahunAjaranController::class, 'aktifkan'])
        ->name('tahun-ajaran.aktifkan');

    Route::apiResource('jurusan', JurusanController::class);
    Route::apiResource('mapel', MapelController::class);
    Route::apiResource('siswa', SiswaController::class);

    Route::apiResource('guru', GuruController::class);
    Route::post('/guru/{guru}/reset-password', [GuruController::class, 'resetPassword'])
        ->name('guru.reset-password');

    // Parameter dinamai eksplisit: singularisasi bawaan Laravel mengubah
    // "kelas" menjadi "kela" dan merusak implicit model binding.
    Route::apiResource('kelas', KelasController::class)->parameters(['kelas' => 'kelas']);
    Route::put('/kelas/{kelas}/wali-kelas', [KelasController::class, 'waliKelas'])
        ->name('kelas.wali-kelas');
    Route::get('/kelas/{kelas}/siswa', [KelasController::class, 'siswaIndex'])->name('kelas.siswa.index');
    Route::post('/kelas/{kelas}/siswa', [KelasController::class, 'siswaStore'])->name('kelas.siswa.store');
    Route::delete('/kelas/{kelas}/siswa/{siswaId}', [KelasController::class, 'siswaDestroy'])->name('kelas.siswa.destroy');

    Route::apiResource('guru-mapel-kelas', GuruMapelKelasController::class)
        ->parameters(['guru-mapel-kelas' => 'guru_mapel_kelas']);
    Route::post('/guru-mapel-kelas/{guru_mapel_kelas}/reopen', [GuruMapelKelasController::class, 'reopen'])
        ->name('guru-mapel-kelas.reopen');
    Route::post('/guru-mapel-kelas/{guru_mapel_kelas}/pengingat', [GuruMapelKelasController::class, 'pengingat'])
        ->name('guru-mapel-kelas.pengingat');
});
