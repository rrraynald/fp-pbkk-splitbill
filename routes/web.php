<?php

use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home']);

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/register', 'auth.register');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('/dashboard', 'dashboard');
    Route::view('/groups', 'groups.index');
    Route::view('/profile', 'profile');

    Route::prefix('groups/{group}')->middleware('can:view,group')->scopeBindings()->group(function () {
        Route::get('/', [PageController::class, 'group']);
        Route::get('expenses/create', [PageController::class, 'expenseForm']);
        Route::get('expenses/{expense}', [PageController::class, 'expense']);
        Route::get('expenses/{expense}/edit', [PageController::class, 'expenseForm'])->can('update', 'expense');
        Route::get('report/pdf', [ReportController::class, 'group']);
        Route::get('report/csv', [ReportController::class, 'groupCsv']);
    });

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::view('dashboard', 'admin.dashboard');
        Route::view('users', 'admin.users');
        Route::view('categories', 'admin.categories');
        Route::view('groups', 'admin.groups');
        Route::get('groups/{group}', [PageController::class, 'adminGroup']);
        Route::view('reports', 'admin.reports');
        Route::get('reports/expenses/pdf', [ReportController::class, 'global']);
    });
});
