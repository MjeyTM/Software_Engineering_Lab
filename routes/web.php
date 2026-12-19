<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ChartController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EncounterController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:reception')->group(function () {
        Route::resource('patients', PatientController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('/patients/{patient}/encounters', [EncounterController::class, 'store'])->name('encounters.store');
        Route::patch('/encounters/{encounter}/assignment', [EncounterController::class, 'assignment'])->name('encounters.assignment');
    });

    Route::get('/encounters', [EncounterController::class, 'index'])->name('encounters.index');
    Route::get('/encounters/{encounter}', [EncounterController::class, 'show'])->name('encounters.show');
    Route::get('/encounters/{encounter}/discharge', [EncounterController::class, 'dischargeDocument'])->name('encounters.discharge-document');

    Route::middleware('role:doctor')->group(function () {
        Route::patch('/encounters/{encounter}/allergies', [ChartController::class, 'allergies'])->name('chart.allergies');
        Route::post('/encounters/{encounter}/notes', [ChartController::class, 'note'])->name('chart.note');
        Route::post('/encounters/{encounter}/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/encounters/{encounter}/discharge', [EncounterController::class, 'discharge'])->name('encounters.discharge');
    });

    Route::middleware('role:nurse')->group(function () {
        Route::post('/encounters/{encounter}/vitals', [ChartController::class, 'vital'])->name('chart.vital');
        Route::post('/encounters/{encounter}/nursing', [ChartController::class, 'nursingAction'])->name('chart.nursing');
    });

    Route::middleware('role:lab,imaging,pharmacy')->group(function () {
        Route::get('/queue', [OrderController::class, 'queue'])->name('orders.queue');
        Route::get('/queue/{order}', [OrderController::class, 'show'])->name('orders.show');
    });
    Route::middleware('role:lab')->group(function () {
        Route::patch('/queue/{order}/priority', [OrderController::class, 'priority'])->name('orders.priority');
        Route::post('/queue/{order}/draft', [OrderController::class, 'saveLab'])->name('orders.draft');
        Route::post('/queue/{order}/publish', [OrderController::class, 'publish'])->name('orders.publish');
    });
    Route::post('/queue/{order}/report', [OrderController::class, 'reportImaging'])->middleware('role:imaging')->name('orders.report');
    Route::post('/queue/{order}/dispense', [OrderController::class, 'dispense'])->middleware('role:pharmacy')->name('orders.dispense');

    Route::middleware('role:finance')->group(function () {
        Route::get('/encounters/{encounter}/invoice', [BillingController::class, 'show'])->name('billing.show');
        Route::post('/encounters/{encounter}/payments', [BillingController::class, 'pay'])->name('billing.pay');
    });

    Route::middleware('role:manager')->group(function () {
        Route::get('/reports', [ReportController::class, 'show'])->name('reports.show');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/users', [AdminController::class, 'users'])->name('users');
        Route::post('/users', [AdminController::class, 'createUser'])->name('users.store');
        Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/catalog', [AdminController::class, 'catalog'])->name('catalog');
        Route::post('/wards', [AdminController::class, 'createWard'])->name('wards.store');
        Route::post('/beds', [AdminController::class, 'createBed'])->name('beds.store');
        Route::patch('/beds/{bed}', [AdminController::class, 'updateBed'])->name('beds.update');
        Route::post('/services', [AdminController::class, 'createService'])->name('services.store');
        Route::patch('/services/{service}', [AdminController::class, 'updateService'])->name('services.update');
        Route::get('/audit', [AdminController::class, 'audit'])->name('audit');
    });
});
