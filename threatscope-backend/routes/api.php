<?php

use App\Http\Controllers\Api\AssetController;
use App\Http\Controllers\Api\ScannerController;
use Illuminate\Support\Facades\Route;

// Asset ids are numeric; anything else is a 404.
Route::pattern('asset', '[0-9]+');

Route::apiResource('assets', AssetController::class);
Route::get('assets/{asset}/scan', [ScannerController::class, 'scanAsset']);
Route::get('scan', [ScannerController::class, 'lookup']);
