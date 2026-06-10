<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;


// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', \App\Livewire\Auth\Login::class)->name('login');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    
    // Root Redirect
    Route::get('/', function () {
        return match (Auth::user()->role) {
            'admin' => redirect()->route('admin.dashboard'),
            'manager' => redirect()->route('manager.dashboard'),
            'kasir' => redirect()->route('pos.console'),
            default => redirect()->route('login'),
        };
    });

    // Logout Route
    Route::post('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    })->name('logout');

    // Admin Operasional Routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', \App\Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::get('/categories', \App\Livewire\Admin\Categories::class)->name('categories');
        Route::get('/suppliers', \App\Livewire\Admin\Suppliers::class)->name('suppliers');
        Route::get('/products', \App\Livewire\Admin\Products::class)->name('products');
        Route::get('/restock', \App\Livewire\Admin\Restock::class)->name('restock');
        Route::get('/opname', \App\Livewire\Admin\Opname::class)->name('opname');
        Route::get('/mutasi', \App\Livewire\Admin\Mutasi::class)->name('mutasi');
    });

    // Kasir Routes
    Route::middleware('role:kasir')->prefix('pos')->name('pos.')->group(function () {
        Route::get('/', function () {
            return redirect()->route('pos.console');
        });
        Route::get('/console', \App\Livewire\Pos\PosConsole::class)->name('console');
        Route::get('/returns', \App\Livewire\Pos\Returns::class)->name('returns');
        Route::get('/history', \App\Livewire\Pos\History::class)->name('history');
    });

    // Manager / Kepala Toko Routes
    Route::middleware('role:manager')->prefix('manager')->name('manager.')->group(function () {
        Route::get('/dashboard', \App\Livewire\Manager\Dashboard::class)->name('dashboard');
        Route::get('/reports', \App\Livewire\Manager\Reports::class)->name('reports');
        Route::get('/shifts', \App\Livewire\Manager\Shifts::class)->name('shifts');
        Route::get('/mutasi', \App\Livewire\Admin\Mutasi::class)->name('mutasi'); // Shares same read-only component
        Route::get('/users', \App\Livewire\Admin\Users::class)->name('users');
        Route::get('/settings', \App\Livewire\Manager\Settings::class)->name('settings');
    });
});
