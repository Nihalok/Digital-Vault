<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\SubscriberController;

// Auth Routes (Public)
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Contact Routes
Route::post('/contact/submit', [ContactController::class, 'submit']);

// Subscribe Routes
Route::post('/subscribe', [SubscriberController::class, 'subscribe']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth Routes (Protected)
    Route::get('/auth/me', [AuthController::class, 'getMe']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

    // File Routes (Protected)
    Route::get('/files/all', [FileController::class, 'getAllFiles']);
    Route::get('/files/search', [FileController::class, 'searchFiles']);
    Route::get('/files/logs', [FileController::class, 'getLogs']);
    Route::post('/files/create-folder', [FileController::class, 'createFolder']);
    Route::post('/files/upload', [FileController::class, 'uploadFile']);
    Route::put('/files/move/{id}', [FileController::class, 'moveFile']);
    Route::delete('/files/{id}', [FileController::class, 'deleteFile']);
});
