<?php

use App\Http\Controllers\Api\ScheduleApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('years', [ScheduleApiController::class, 'years']);
    Route::get('zip/{zip}', [ScheduleApiController::class, 'zip']);
    Route::get('schedule', [ScheduleApiController::class, 'schedule']);
});
