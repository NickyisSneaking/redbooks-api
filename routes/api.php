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

        Route::get('/user', function (Request $request) {
            return $request->user();
        })->middleware('abilities:profile:read');

        Route::apiResource('books', BookController::class)
            ->except(['index', 'show'])
            ->middleware('abilities:books:manage');

        Route::apiResource('users', UserController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->middleware('abilities:users:manage');

        Route::get('/users/{user}', [UserController::class, 'show'])
            ->middleware('ability:users:manage,profile:read');

        Route::get('/users/{user}/loans', [LoanController::class, 'userLoans'])
            ->middleware('abilities:loans:read');

        Route::get('/books/{book}/loans', [LoanController::class, 'bookLoans'])
            ->middleware('abilities:books:manage');

        Route::get('/loans', [LoanController::class, 'index'])
            ->middleware('abilities:loans:read');

        Route::post('/books/{book}/borrow', [LoanController::class, 'borrow'])
            ->middleware('abilities:loans:borrow');

        Route::post('/loans/{loan}/return', [LoanController::class, 'returnBook'])
            ->middleware('abilities:loans:return');
    });

});


