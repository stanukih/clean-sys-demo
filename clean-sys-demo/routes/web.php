<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function (Request $request) {
        return match ($request->user()?->role?->type) {
            'admin' => to_route('admin.dashboard'),
            'manager' => to_route('manager.dashboard'),
            'assignee' => to_route('assignee.dashboard'),
            null => to_route('customer.dashboard'),
            default => abort(403),
        };
    })->name('dashboard');
    Route::middleware(['role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {
        Route::livewire('/', 'pages::customer.dashboard')
            ->name('dashboard');
    });
    Route::middleware(['role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::livewire('/', 'pages::admin.dashboard')
            ->name('dashboard');
    });
    Route::middleware(['role:manager'])
    ->prefix('manager')
    ->name('manager.')
    ->group(function () {
        Route::livewire('/', 'pages::manager.dashboard')
            ->name('dashboard');
    });
    Route::middleware(['role:assignee'])
    ->prefix('assignee')
    ->name('assignee.')
    ->group(function () {
        Route::livewire('/', 'pages::assignee.dashboard')
            ->name('dashboard');
    });
});

require __DIR__.'/settings.php';
