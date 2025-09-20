<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuperadminController;

Route::middleware(['auth:sanctum', 'ensure.superadmin'])
    ->prefix('superadmin')
    ->group(function () {
        Route::get('/viewusers', [SuperadminController::class, 'view']);
        Route::put('/user/toggle-status/{id}', [SuperadminController::class, 'toggleStatus']);
        require __DIR__ . '/tasks.php';
    });

 