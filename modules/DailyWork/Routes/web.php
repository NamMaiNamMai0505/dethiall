<?php

use Illuminate\Support\Facades\Route;
use Modules\DailyWork\Controllers\DailyWorkController;

Route::middleware(['web', 'auth'])
    ->prefix('khung-gio-cong-viec')
    ->name('daily-work.')
    ->group(function (): void {
        Route::get('/', [DailyWorkController::class, 'index'])->name('index');
        Route::get('/xuat-word', [DailyWorkController::class, 'exportWord'])->name('export.word');
        Route::post('/', [DailyWorkController::class, 'store'])->name('store');
        Route::patch('/{entry}', [DailyWorkController::class, 'update'])->name('update');
        Route::delete('/{entry}', [DailyWorkController::class, 'destroy'])->name('destroy');
    });
