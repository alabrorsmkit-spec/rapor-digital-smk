<?php

use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

// Backend ini API-only: antarmuka pengguna ada di frontend Next.js.
// Route web root hanya penanda bahwa API hidup.
Route::get('/', fn () => ApiResponse::success([
    'app' => config('app.name'),
    'api' => url('/api/v1/health'),
]));
