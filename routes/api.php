<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::post('login', [AuthController::class, 'login']);

    Route::apiResource('books', BookController::class)->only(['index', 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::apiResource('books', BookController::class)->except(['index', 'show']);
        Route::apiResource('users', UserController::class);

        Route::get('/users/{user}/loans', [LoanController::class, 'userLoans']);
        Route::get('/books/{book}/loans', [LoanController::class, 'bookLoans']);

        Route::get('/loans', [LoanController::class, 'index']);
        Route::post('/books/{book}/borrow', [LoanController::class, 'borrow']);
        Route::post('/loans/{loan}/return', [LoanController::class, 'returnBook']);

        Route::get('/user', function (Request $request) {
            return $request->user();
        });
    });

});