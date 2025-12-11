<?php

use App\Http\Controllers\map\peta_temutukarController;
use App\Http\Controllers\profileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    // Point Map Routes
    Route::get('point-map', [profileController::class, 'showPointMap'])->name('point-map');
    Route::post('point-map/create', [profileController::class, 'createPointOnMap'])->name('point-map.create');
    Route::post('point-map/interest', [profileController::class, 'markPointInterest'])->name('point-map.interest');
    Route::get('point-map/my-interests', [profileController::class, 'getUserPointsInterested'])->name('point-map.my-interests');
    Route::delete('point-map/interest/{id}', [profileController::class, 'removePointInterest'])->name('point-map.interest.delete');
});

Route::prefix('peta')->group(function () {
    Route::get('/swap-items', [peta_temutukarController::class, 'index'])->name('peta.swap-items');
    Route::get('/swap-items/{id}', [peta_temutukarController::class, 'show'])->name('peta.swap-items.show');
});

require __DIR__.'/settings.php';