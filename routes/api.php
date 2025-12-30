<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\TranslationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Public export routes (no authentication required for frontend consumption)
Route::prefix('export')->group(function () {
    Route::get('/translations', [ExportController::class, 'export']);
    Route::get('/locales', [ExportController::class, 'locales']);
    Route::get('/tags', [ExportController::class, 'tags']);
});

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Authentication routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
    });

    // Translation management routes
    Route::prefix('translations')->group(function () {
        Route::get('/', [TranslationController::class, 'index']);
        Route::post('/', [TranslationController::class, 'store']);
        Route::get('/search', [TranslationController::class, 'search']);
        Route::get('/statistics', [TranslationController::class, 'statistics']);
        Route::get('/{id}', [TranslationController::class, 'show']);
        Route::put('/{id}', [TranslationController::class, 'update']);
        Route::patch('/{id}', [TranslationController::class, 'update']);
        Route::delete('/{id}', [TranslationController::class, 'destroy']);
    });

    // Export cache management (protected)
    Route::post('/export/clear-cache', [ExportController::class, 'clearCache']);
});
