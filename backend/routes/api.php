<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\QuoteController;
use App\Http\Controllers\API\ChangeOrderController;
use App\Http\Controllers\API\TaskController;
use App\Http\Controllers\API\ExpenseController;
use App\Http\Controllers\API\PhotoController;
use App\Http\Controllers\API\WorkerAssignmentController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public authentication routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth routes
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    
    // Project routes
    Route::apiResource('projects', ProjectController::class);
    Route::get('/projects/{id}/dashboard', [ProjectController::class, 'dashboard']);
    
    // Quote routes
    Route::apiResource('quotes', QuoteController::class);
    Route::post('/quotes/{id}/send', [QuoteController::class, 'send']);
    Route::post('/quotes/{id}/approve', [QuoteController::class, 'approve']);
    Route::post('/quotes/{id}/reject', [QuoteController::class, 'reject']);
    
    // Change order routes
    Route::apiResource('change-orders', ChangeOrderController::class);
    Route::post('/change-orders/{id}/approve', [ChangeOrderController::class, 'approve']);
    Route::post('/change-orders/{id}/reject', [ChangeOrderController::class, 'reject']);
    
    // Task routes
    Route::apiResource('tasks', TaskController::class);
    Route::post('/tasks/{id}/complete', [TaskController::class, 'complete']);
    
    // Expense routes
    Route::apiResource('expenses', ExpenseController::class);
    
    // Photo routes
    Route::apiResource('photos', PhotoController::class);
    Route::post('/photos/upload', [PhotoController::class, 'upload']);
    
    // Worker assignment routes
    Route::apiResource('worker-assignments', WorkerAssignmentController::class);
    Route::get('/workers', [WorkerAssignmentController::class, 'getWorkers']);
    
});