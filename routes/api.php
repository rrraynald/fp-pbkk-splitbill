<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BalanceController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\SettlementController;
use Illuminate\Support\Facades\Route;

// Prefix /api/v1 diatur di bootstrap/app.php.
Route::middleware('guest')->prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::put('password', [AuthController::class, 'updatePassword'])->middleware('throttle:6,1');
    });

    Route::get('dashboard', DashboardController::class);
    Route::get('categories', CategoryController::class);

    Route::apiResource('groups', GroupController::class);
    Route::prefix('groups/{group}')->middleware('can:view,group')->scopeBindings()->group(function () {
        Route::apiResource('members', MemberController::class)->except('show');
        Route::apiResource('expenses', ExpenseController::class);
        Route::get('balances', BalanceController::class);
        Route::apiResource('settlements', SettlementController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', Admin\DashboardController::class);
        Route::apiResource('users', Admin\UserController::class);
        Route::apiResource('categories', Admin\CategoryController::class)->except('show');
        Route::apiResource('groups', Admin\GroupController::class)->only(['index', 'show']);
    });
});
