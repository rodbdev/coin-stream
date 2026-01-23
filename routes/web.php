<?php

use App\Http\Controllers\BitcoinController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login'); 
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('/bitcoin', [BitcoinController::class, 'index'])->name('bitcoin.index');
    Route::get('/bitcoin/price', [BitcoinController::class, 'getPrice'])->name('bitcoin.price');
    
    // Historial
    Route::get('/bitcoin/history', [BitcoinController::class, 'history'])->name('bitcoin.history');
    
    // Forzar actualización (solo admin)
    Route::post('/bitcoin/force-update', [BitcoinController::class, 'forceUpdate'])->name('bitcoin.force-update');
    
    // Simulación para testing
    Route::post('/bitcoin/simulate', [BitcoinController::class, 'simulateWebsocket'])->name('bitcoin.simulate');

    });