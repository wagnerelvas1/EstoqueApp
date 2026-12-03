<?php

use App\Http\Controllers\AppearanceSettingsController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('/configuracoes', [AppearanceSettingsController::class, 'edit'])
    ->name('settings.edit');

Route::patch('/configuracoes/aparencia', [AppearanceSettingsController::class, 'update'])
    ->name('settings.appearance.update');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');

    Route::patch('/configuracoes/perfil', [ProfileSettingsController::class, 'updateProfile'])
        ->name('settings.profile.update');

    Route::patch('/configuracoes/senha', [ProfileSettingsController::class, 'updatePassword'])
        ->name('settings.password.update');

    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('users.index');

    Route::post('/usuarios', [UserController::class, 'store'])
        ->name('users.store');

    Route::patch('/usuarios/{usuario}', [UserController::class, 'update'])
        ->name('users.update');

    Route::delete('/usuarios/{usuario}', [UserController::class, 'destroy'])
        ->name('users.destroy');
});
