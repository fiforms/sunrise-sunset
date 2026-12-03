<?php

use App\Http\Controllers\Api\ScheduleApiController;
use Illuminate\Support\Facades\Route;

// Public, same for everyone: shared caches (e.g. Cloudflare) browsers keep it 5 minutes, shared caches 30 minutes, then revalidate by ETag.
Route::middleware(['throttle:60,1', 'cache.headers:public;max_age=300;s_maxage=1800;etag'])->group(function () {
    Route::get('years', [ScheduleApiController::class, 'years']);
    Route::get('zip/{zip}', [ScheduleApiController::class, 'zip']);
    Route::get('schedule', [ScheduleApiController::class, 'schedule']);
});
