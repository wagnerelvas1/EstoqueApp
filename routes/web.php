<?php

use App\Http\Controllers\AppearanceSettingsController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::get('/configuracoes', [AppearanceSettingsController::class, 'edit'])
    ->name('settings.edit');

Route::patch('/configuracoes/aparencia', [AppearanceSettingsController::class, 'update'])
    ->name('settings.appearance.update');
