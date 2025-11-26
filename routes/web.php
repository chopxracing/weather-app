<?php

use App\Http\Controllers\WeatherController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;


Route::get('/', function () {
    return view('weather_form');
})->name('weather.form');

// 2. Роут для обработки формы и отображения результатов погоды
Route::get('/weather-result', [WeatherController::class, 'getWeather'])->name('weather.show');


Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});

require __DIR__.'/settings.php';
