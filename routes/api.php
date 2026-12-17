<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json([
        'success' => true,
        'message' => 'Service Kelompok 3 Aktif',
        'data' => [
            'status' => 'ok',
            'service' => 'sikap-kelompok3',
            'time' => now()->toIso8601String(),
        ],
    ], 200);
});

/*
|--------------------------------------------------------------------------
| Integrasi dengan Kelompok 1 (Endpoint Kontrak)
|--------------------------------------------------------------------------
*/
Route::prefix('integrasi')
    ->middleware(['auth:sanctum', 'throttle:api'])
    ->group(function () {});

require app_path('BackendKel3/routes.php');

Route::middleware('throttle:api')->group(function () {
    require app_path('BackendKel2/routes.php');
});

require app_path('BackendKel1/routes.php');
