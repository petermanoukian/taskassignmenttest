<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;

//Route::get('/sanctum/csrf-cookie', fn () => response()->noContent());
Route::post('/login', [AuthController::class, 'login']);

Route::post('/logout', [AuthController::class, 'logout']);

Route::get('/check-auth', function () {
    return response()->json(['status' => 'ok']);
})->middleware('auth:sanctum');


Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });
    //Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', fn () => response()->json(['message' => 'Welcome to the protected dashboard']));
});
require __DIR__.'/superadmin.php';
