<?php

use App\Http\Controllers\AppearanceSettingsController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\LocalEstoqueController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\UnidadeMedidaController;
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

    Route::get('/unidades-medida', [UnidadeMedidaController::class, 'index'])
        ->name('unidades-medida.index');

    Route::post('/unidades-medida', [UnidadeMedidaController::class, 'store'])
        ->name('unidades-medida.store');

    Route::patch('/unidades-medida/{unidadeMedida}', [UnidadeMedidaController::class, 'update'])
        ->name('unidades-medida.update');

    Route::delete('/unidades-medida/{unidadeMedida}', [UnidadeMedidaController::class, 'destroy'])
        ->name('unidades-medida.destroy');

    Route::get('/categorias', [CategoriaController::class, 'index'])
        ->name('categorias.index');

    Route::post('/categorias', [CategoriaController::class, 'store'])
        ->name('categorias.store');

    Route::patch('/categorias/{categoria}', [CategoriaController::class, 'update'])
        ->name('categorias.update');

    Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])
        ->name('categorias.destroy');

    Route::get('/locais-estoque', [LocalEstoqueController::class, 'index'])
        ->name('locais-estoque.index');

    Route::post('/locais-estoque', [LocalEstoqueController::class, 'store'])
        ->name('locais-estoque.store');

    Route::patch('/locais-estoque/{localEstoque}', [LocalEstoqueController::class, 'update'])
        ->name('locais-estoque.update');

    Route::delete('/locais-estoque/{localEstoque}', [LocalEstoqueController::class, 'destroy'])
        ->name('locais-estoque.destroy');
});
