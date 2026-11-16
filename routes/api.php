<?php

use App\Http\Controllers\Api\HolidayController;
use Illuminate\Support\Facades\Route;

Route::prefix('holidays')->name('api.holidays.')->group(function () {
    Route::get('/', [HolidayController::class, 'index'])->name('index');
    Route::get('/dates', [HolidayController::class, 'dates'])->name('dates');
    Route::get('/check', [HolidayController::class, 'check'])->name('check');
    Route::post('/calculate-due-date', [HolidayController::class, 'calculateDueDate'])->name('calculate-due-date');
    Route::post('/top-options', [HolidayController::class, 'topOptions'])->name('top-options');
});