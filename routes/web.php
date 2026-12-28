<?php

use App\Http\Controllers\AssetController;
use Illuminate\Support\Facades\Route;

Route::get('/assets/{path}', [AssetController::class, 'show'])
    ->where('path', '.*')
    ->name('assets.show');

Route::get('/', function () {
    return view('welcome');
});
