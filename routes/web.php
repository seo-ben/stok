<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\PlatformShopController;
use App\Http\Controllers\PurchaseReceiptController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::middleware(['auth', 'active.shop'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/articles', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::post('/articles', [IngredientController::class, 'store'])->name('ingredients.store');
    Route::get('/articles/{ingredient}', [IngredientController::class, 'show'])->name('ingredients.show');
    Route::put('/articles/{ingredient}', [IngredientController::class, 'update'])->name('ingredients.update');
    Route::delete('/articles/{ingredient}', [IngredientController::class, 'destroy'])->name('ingredients.destroy');

    Route::get('/mouvements', [StockMovementController::class, 'index'])->name('movements.index');
    Route::post('/mouvements', [StockMovementController::class, 'store'])->name('movements.store');
    Route::get('/stock/pdf', [StockMovementController::class, 'reportPdf'])->name('stock.pdf');

    Route::get('/bons-achat', [PurchaseReceiptController::class, 'index'])->name('purchases.index');
    Route::get('/bons-achat/nouveau', [PurchaseReceiptController::class, 'create'])->name('purchases.create');
    Route::post('/bons-achat', [PurchaseReceiptController::class, 'store'])->name('purchases.store');
    Route::get('/bons-achat/{purchase}', [PurchaseReceiptController::class, 'show'])->name('purchases.show');
    Route::get('/bons-achat/{purchase}/facture', [PurchaseReceiptController::class, 'invoice'])->name('purchases.invoice');

    Route::get('/fournisseurs', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/fournisseurs', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::put('/fournisseurs/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/fournisseurs/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');
});

Route::middleware(['auth', 'super.admin'])
    ->prefix('plateforme-gestion')
    ->name('platform.')
    ->group(function () {
        Route::get('/', [PlatformShopController::class, 'index'])->name('shops.index');
        Route::post('/boutiques', [PlatformShopController::class, 'store'])->name('shops.store');
        Route::put('/boutiques/{shop}', [PlatformShopController::class, 'update'])->name('shops.update');
        Route::patch('/boutiques/{shop}/toggle', [PlatformShopController::class, 'toggle'])->name('shops.toggle');
        Route::post('/boutiques/{shop}/utilisateurs', [PlatformShopController::class, 'storeUser'])->name('shops.users.store');
    });
