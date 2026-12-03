<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\OfferingController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

// Public (no login)
Route::get('/', [ScheduleController::class, 'index'])->name('home');
Route::get('/schedule', [ScheduleController::class, 'legacy'])->name('schedule');
Route::get('/schedule.pdf', [ScheduleController::class, 'pdf'])->middleware('throttle:20,1')->name('schedule.pdf');
Route::get('/print', [ScheduleController::class, 'print'])->name('print');
Route::get('/zip/{zip}', [ScheduleController::class, 'zip'])->middleware('throttle:60,1')->where('zip', '[0-9\-]{5,10}')->name('zip.lookup');
Route::view('/api-docs', 'api-docs')->name('api.docs');
Route::view('/calculator', 'calculator')->name('calculator');
Route::get('/reference/sunrise_sunset.js', fn () => response()->file(base_path('reference/sunrise_sunset.js'), ['Content-Type' => 'text/javascript; charset=utf-8']))->name('reference.js');
Route::get('/reference/timezone_lookup.js', fn () => response()->file(base_path('reference/timezone_lookup.js'), ['Content-Type' => 'text/javascript; charset=utf-8']))->name('reference.tzjs');
Route::get('/reference/timezones.bin', fn () => response()->file(resource_path('data/timezones.bin'), ['Content-Type' => 'application/octet-stream']))->name('reference.tzdata');
Route::get('/reference/timezones.txt', fn () => response()->file(resource_path('data/timezones.README.txt'), ['Content-Type' => 'text/plain; charset=utf-8']))->name('reference.tzreadme');
Route::get('/reference/sunrise_sunset.vba', fn () => response()->file(base_path('reference/sunrise_sunset.vba'), ['Content-Type' => 'text/plain; charset=utf-8']))->name('reference.vba');
Route::get('/branding/logo', [BrandingController::class, 'logo'])->name('branding.logo');

// Admin
Route::prefix('admin')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('offerings', [OfferingController::class, 'index'])->name('admin.offerings');
        Route::post('offerings', [OfferingController::class, 'store'])->name('admin.offerings.store');
        Route::post('offerings/bulk', [OfferingController::class, 'bulk'])->name('admin.offerings.bulk');
        Route::put('offerings/{offering}', [OfferingController::class, 'update'])->name('admin.offerings.update');
        Route::delete('offerings/{offering}', [OfferingController::class, 'destroy'])->name('admin.offerings.destroy');

        Route::get('cities', [CityController::class, 'index'])->name('admin.cities');
        Route::post('cities', [CityController::class, 'store'])->name('admin.cities.store');
        Route::get('cities/lookup/{zip}', [CityController::class, 'lookup'])->name('admin.cities.lookup');
        Route::put('cities/{city}', [CityController::class, 'update'])->name('admin.cities.update');
        Route::delete('cities/{city}', [CityController::class, 'destroy'])->name('admin.cities.destroy');

        Route::get('settings', [SettingsController::class, 'edit'])->name('admin.settings');
        Route::put('settings', [SettingsController::class, 'update'])->name('admin.settings.update');
    });
});
