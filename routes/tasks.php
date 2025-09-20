<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;

Route::get('/tasks/view/{userid?}', [TaskController::class, 'view']);
Route::match(['get', 'post'], '/task/create/{userid?}', [TaskController::class, 'create']);
Route::post('/task/add', [TaskController::class, 'store']);

Route::get('/task/edit/{id}', [TaskController::class, 'edit'])->name('superadmintask.edit');

Route::post('/tasks/check', [TaskController::class, 'check']);
Route::post('/tasks/checkedit', [TaskController::class, 'checkedit']);
Route::put('/task/update/{id}', [TaskController::class, 'update']);
Route::delete('/task/delete/{id}', [TaskController::class, 'destroy']);
Route::post('/tasks/deletemany', [TaskController::class, 'destroyMany']); 

