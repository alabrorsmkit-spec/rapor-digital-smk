<?php

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — semua rute di sini berada di bawah prefix /api/v1
| (diatur lewat apiPrefix di bootstrap/app.php).
|--------------------------------------------------------------------------
*/

Route::get('/health', HealthController::class)->name('health');
