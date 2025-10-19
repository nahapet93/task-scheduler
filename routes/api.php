<?php

declare(strict_types=1);

use App\Http\Controllers\Api\IndexController;
use Illuminate\Support\Facades\Route;

Route::get('/index', [IndexController::class, 'index'])
    ->name('index');
//    ->middleware('auth:sanctum');
