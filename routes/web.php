<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'app' => 'Steel POS API',
        'status' => 'running',
        'version' => '2.0',
    ]);
});
