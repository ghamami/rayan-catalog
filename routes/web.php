<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PriceController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\InfoController;
use Illuminate\Support\Facades\Route;

Route::get('/', CatalogController::class)->name('catalog');
Route::get('/info', InfoController::class)->name('info');

Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/setup', [AuthController::class, 'setupForm'])->name('setup');
Route::post('/setup', [AuthController::class, 'setup']);

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::post('products/reorder', [ProductController::class, 'reorder'])->name('products.reorder');
    Route::resource('products', ProductController::class)->except('show');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('prices', [PriceController::class, 'index'])->name('prices.index');
    Route::post('prices', [PriceController::class, 'apply'])->name('prices.apply');
    Route::post('prices/{batch}/undo', [PriceController::class, 'undo'])->name('prices.undo');

    Route::resource('invoices', InvoiceController::class);
    Route::resource('customers', CustomerController::class);

    Route::post('customers/{customer}/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::post('payments/{payment}/clear', [PaymentController::class, 'clear'])->name('payments.clear');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/convert-images', [SettingsController::class, 'convertImages'])->name('settings.convert');
    Route::post('settings/password', [SettingsController::class, 'password'])->name('settings.password');
});
