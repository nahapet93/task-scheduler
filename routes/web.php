<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Serve the Vue.js SPA for all non-API routes
Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');
