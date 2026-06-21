<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuildController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ComponentController;
use App\Http\Controllers\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'message' => 'Welcome',
    ]);
});

Route::controller(AuthController::class)->group(function () {
    Route::post('/register', 'register');
    Route::post('/login', 'login');
});

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/attribute-schemas', [CategoryController::class, 'attributeSchemas']);
Route::get('/categories/{category}/attribute-schema', [CategoryController::class, 'attributeSchema']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::controller(ComponentController::class)->group(function () {
        Route::get('/components', 'index');
        Route::get('/components/compatible', 'compatible');
        Route::get('/components/{component}', 'show');

        Route::middleware('admin')->group(function () {
            Route::post('/components', 'store');
            Route::put('/components/{component}', 'update');
            Route::delete('/components/{component}', 'destroy');
        });
    });

    Route::middleware('admin')->group(function () {
        Route::apiResource('categories', CategoryController::class)->except(['index']);
    });

    Route::controller(BuildController::class)->group(function () {
        Route::post('/builds/compare', 'compare');
        Route::post('/builds/preview', 'preview');
        Route::get('/builds', 'index');
        Route::post('/builds', 'store');
        Route::get('/builds/{build}', 'show');
        Route::put('/builds/{build}', 'update');
        Route::delete('/builds/{build}', 'destroy');
    });

    Route::controller(QuoteController::class)->group(function () {
        Route::get('/builds/{build}/quotes', 'index');
        Route::get('/builds/{build}/quote/export', 'downloadExport');
        Route::post('/builds/{build}/quote', 'store');
        Route::get('/builds/{build}/quote', 'show');
    });
});
