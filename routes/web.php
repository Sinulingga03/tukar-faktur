<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\InvoiceReceiptController;
use App\Http\Controllers\SilloController;
use App\Http\Controllers\TukarFakturController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ─── Guest Routes (Login) ─────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

// ─── Public API Routes (API Key Auth) ─────────────────────────────────
Route::middleware('api.key')->group(function () {
    Route::get('/api/sillo', [SilloController::class, 'index'])->name('api.sillo.search');
});

// ─── Authenticated Routes ─────────────────────────────────────────
Route::middleware('auth')->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Redirect root to receipts index
    Route::get('/', function () {
        return redirect()->route('receipts.index');
    });

    // Tukar Faktur Routes (Finance-Admin & IT-Admin both can access)
    Route::prefix('receipts')->name('receipts.')->group(function () {
        Route::get('/export', [InvoiceReceiptController::class, 'export'])->name('export');
        Route::get('/', [InvoiceReceiptController::class, 'index'])->name('index');
        Route::get('/create', [InvoiceReceiptController::class, 'create'])->name('create');
        Route::post('/', [InvoiceReceiptController::class, 'store'])->name('store');
        Route::get('/{receipt}', [InvoiceReceiptController::class, 'preview'])->name('show');
        Route::get('/{receipt}/preview', [InvoiceReceiptController::class, 'preview'])->name('preview');
        Route::get('/{receipt}/edit', [InvoiceReceiptController::class, 'edit'])->name('edit');
        Route::put('/{receipt}', [InvoiceReceiptController::class, 'update'])->name('update');
        Route::delete('/{receipt}', [InvoiceReceiptController::class, 'destroy'])->name('destroy');

        // Live Inline Updates from Preview
        Route::post('/{receipt}/inline-update', [InvoiceReceiptController::class, 'updateInline'])->name('inline-update');
        Route::post('/{receipt}/items', [InvoiceReceiptController::class, 'addItemInline'])->name('items.add');
        Route::delete('/{receipt}/items/{item}', [InvoiceReceiptController::class, 'deleteItemInline'])->name('items.delete');

        // Attachments
        Route::post('/{receipt}/attachments', [InvoiceReceiptController::class, 'uploadAttachment'])->name('attachments.upload');
        Route::delete('/{receipt}/attachments/{attachment}', [InvoiceReceiptController::class, 'deleteAttachment'])->name('attachments.delete');
    });

    // Helper API endpoints (used reactively by Vue components)
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/next-number', [InvoiceReceiptController::class, 'apiGetNextNumber'])->name('next-number');
        Route::get('/calculate-due-date', [InvoiceReceiptController::class, 'apiCalculateDueDate'])->name('calculate-due-date');
    });

    // Companies: finance-admin dapat akses halaman & kelola data company
    Route::prefix('companies')->name('companies.')->middleware('role:finance-admin')->group(function () {
        Route::get('/', [CompanyController::class, 'index'])->name('index');
        Route::put('/{company}', [CompanyController::class, 'update'])->name('update');
        Route::post('/{company}/logo', [CompanyController::class, 'uploadLogo'])->name('logo.upload');
        Route::delete('/{company}/logo', [CompanyController::class, 'deleteLogo'])->name('logo.delete');
    });

    // User Management: hanya it-admin yang dapat mengelola user
    Route::prefix('users')->name('users.')->middleware('role:it-admin')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });

    // Rekap Data Tukar Faktur PT Sillo Maritime Perdana (trackingDO-dev integration)
    Route::prefix('rekap-sillo')->name('rekap-sillo.')->group(function () {
        Route::get('/', [TukarFakturController::class, 'index'])->name('index');
        Route::get('/export', [TukarFakturController::class, 'export'])->name('export');
    });
});
