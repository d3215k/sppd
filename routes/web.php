<?php

use App\Http\Controllers\SppdPrintController;
use Illuminate\Support\Facades\Route;

Route::redirect('/admin', '/');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/sppd/{sppd}/print/{document?}', SppdPrintController::class)
        ->name('sppd.print');
});

require __DIR__.'/settings.php';
