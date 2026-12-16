<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlanetController;
use App\Http\Controllers\StarController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::inertia('/about', 'About')->name('about');

Route::get('/planets', [PlanetController::class, 'index'])->name('planets.index');
Route::get('/planets/{exoplanet:name}', [PlanetController::class, 'show'])->name('planets.show');
Route::get('/stars/{star:name}', [StarController::class, 'show'])->name('stars.show');
