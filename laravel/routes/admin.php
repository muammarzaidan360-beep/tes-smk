<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ShiftController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:admin')->group(function () {
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('products', ProductController::class)->except(['index', 'show']);
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/admin/shifts', [ShiftController::class, 'index'])->name('admin.shifts.index');
    Route::get('/admin/shifts/{shift}', [ShiftController::class, 'show'])->name('admin.shifts.show');
    Route::post('/admin/shifts/{shift}/force-close', [ShiftController::class, 'forceClose'])->name('admin.shifts.force-close');
});
