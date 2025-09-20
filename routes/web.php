<?php

use Illuminate\Support\Facades\Route;

Route::get('/clear', function() {
    $exitCode = \Artisan::call('config:cache');
    $exitCode = \Artisan::call('cache:clear');
    $exitCode = \Artisan::call('route:clear');
    $exitCode = \Artisan::call('view:clear');
	$exitCode = \Artisan::call('config:clear');
    return '<h1>Clear Config cleared</h1>';
});




Route::get('/', function () {
    return view('welcome');
});

Route::get('/debug-user', function () {
    return response()->json([
        'user' => auth()->user(),
    ]);
});
Route::post('/broadcasting/auth', function () {
    return response()->json([
        'user' => auth()->user(),
        'session' => session()->all(),
        'cookies' => request()->cookie(),
        'headers' => request()->headers->all(),
    ]);
});
