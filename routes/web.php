<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HandoutActivationController;
use App\Http\Controllers\HandoutController;
use App\Http\Controllers\HandoutEnhancementController;
use App\Http\Controllers\HandoutEnhancementUsageController;
use App\Http\Controllers\HandoutImageController;
use App\Http\Controllers\HandoutVisibilityController;
use App\Http\Controllers\PaddController;
use App\Http\Controllers\StarshipController;
use App\Http\Controllers\StarshipVisibilityController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Welcome', [
    'canRegister' => Setting::registrationEnabled(),
]))->name('home');

Route::middleware('throttle:padd')->group(function () {
    Route::get('padd/{user:padd_token}', [PaddController::class, 'show'])->name('padd.show');
    Route::get('padd/{user:padd_token}/image', [PaddController::class, 'image'])->name('padd.image');
    Route::get('padd/{user:padd_token}/handouts/{handout}', [PaddController::class, 'handout'])->scopeBindings()->name('padd.handout');
    Route::get('padd/{user:padd_token}/handouts/{handout}/image', [PaddController::class, 'handoutImage'])->scopeBindings()->name('padd.handout.image');
    Route::get('padd/{user:padd_token}/starships', [PaddController::class, 'starships'])->name('padd.starships');
    Route::get('padd/{user:padd_token}/starships/{starship}', [PaddController::class, 'starship'])->scopeBindings()->name('padd.starship');
    Route::get('padd/{user:padd_token}/version', [PaddController::class, 'version'])->name('padd.version');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::inertia('documentation', 'Documentation')->name('documentation');

    Route::post('handouts/enhance', HandoutEnhancementController::class)->middleware('throttle:10,1')->name('handouts.enhance');
    Route::get('handouts/enhance/usage', HandoutEnhancementUsageController::class)->middleware('throttle:30,1')->name('handouts.enhance.usage');
    Route::resource('handouts', HandoutController::class)->except('show');
    Route::resource('starships', StarshipController::class)->except('show');
    Route::put('starships/{starship}/visibility', [StarshipVisibilityController::class, 'update'])->name('starships.visibility.update');
    Route::delete('starships/{starship}/visibility', [StarshipVisibilityController::class, 'destroy'])->name('starships.visibility.destroy');
    Route::get('handouts/{handout}/image', HandoutImageController::class)->name('handouts.image');
    Route::put('handouts/{handout}/activation', [HandoutActivationController::class, 'update'])->name('handouts.activation.update');
    Route::delete('handouts/{handout}/activation', [HandoutActivationController::class, 'destroy'])->name('handouts.activation.destroy');
    Route::put('handouts/{handout}/visibility', [HandoutVisibilityController::class, 'update'])->name('handouts.visibility.update');
    Route::delete('handouts/{handout}/visibility', [HandoutVisibilityController::class, 'destroy'])->name('handouts.visibility.destroy');
});

Route::middleware(['auth', 'verified', 'can:administrate'])->group(function () {
    Route::get('administration', [AdministrationController::class, 'edit'])->name('administration.edit');
    Route::patch('administration', [AdministrationController::class, 'update'])->name('administration.update');
});

require __DIR__.'/settings.php';
