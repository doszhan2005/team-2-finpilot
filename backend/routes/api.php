<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\BudgetPlanController;
use App\Http\Controllers\CategoryManagementController;
use App\Http\Controllers\CsvImportController;
use App\Http\Controllers\ExchangeRateController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TransactionController;
use App\Http\Middleware\VerifyJwtSession;
use Illuminate\Support\Facades\Route;

$routes = function (): void {
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware(['auth:sanctum', VerifyJwtSession::class])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::get('/categories', [TransactionController::class, 'categories']);
        Route::post('/categories', [CategoryManagementController::class, 'store']);
        Route::put('/categories/{id}', [CategoryManagementController::class, 'update'])->whereNumber('id');
        Route::delete('/categories/{id}', [CategoryManagementController::class, 'destroy'])->whereNumber('id');
        Route::get('/transactions', [TransactionController::class, 'index']);
        Route::post('/transactions', [TransactionController::class, 'store']);
        Route::get('/transactions/{id}', [TransactionController::class, 'show'])->whereNumber('id');
        Route::put('/transactions/{id}', [TransactionController::class, 'update'])->whereNumber('id');
        Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->whereNumber('id');
        Route::post('/transactions/{id}/restore', [TransactionController::class, 'restore'])->whereNumber('id');
        Route::post('/transactions/import', CsvImportController::class)->middleware('throttle:10,1');
        Route::get('/accounts', [AccountController::class, 'index']);
        Route::post('/accounts', [AccountController::class, 'store']);
        Route::put('/accounts/{id}', [AccountController::class, 'update'])->whereNumber('id');
        Route::delete('/accounts/{id}', [AccountController::class, 'destroy'])->whereNumber('id');
        Route::get('/budgets', [BudgetController::class, 'index']);
        Route::post('/budgets', [BudgetController::class, 'store']);
        Route::post('/budgets/{id}/restore', [BudgetController::class, 'restore'])->whereNumber('id');
        Route::post('/budgets/plan', BudgetPlanController::class);
        Route::get('/statistics', [StatisticsController::class, 'index']);
        Route::get('/reports/monthly', [StatisticsController::class, 'monthly']);
        Route::get('/reports/monthly.csv', [StatisticsController::class, 'export']);
        Route::get('/tags', [TagController::class, 'index']);
        Route::post('/tags', [TagController::class, 'store']);
        Route::put('/transactions/{id}/tags', [TagController::class, 'sync'])->whereNumber('id');
        Route::get('/exchange-rates', ExchangeRateController::class)->middleware('throttle:30,1');
        Route::get('/admin/users', [AuthController::class, 'users']);
        Route::put('/admin/users/{id}/role', [AdminController::class, 'updateRole'])->whereNumber('id');
    });
};

$routes();
Route::prefix('v1')->group($routes);
