<?php

use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Kasir\ShiftController;
use App\Http\Controllers\Kasir\TransactionController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin,kasir')->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/stock-mutations', [TransactionController::class, 'mutations'])->name('stock.mutations');
});

Route::middleware('role:kasir')->group(function () {
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/api/products', [TransactionController::class, 'products'])->name('api.products');
    Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
    Route::post('/shifts/close', [ShiftController::class, 'close'])->name('shifts.close');
    Route::get('/shifts/report', [ShiftController::class, 'report'])->name('shifts.report');
    Route::get('/shifts/history', [ShiftController::class, 'history'])->name('shifts.history');
    Route::post('/shifts/cash-movements', [ShiftController::class, 'storeCashMovement'])->name('shifts.cash-movements.store');
});
