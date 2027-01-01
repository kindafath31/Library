<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BorrowingController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FavouriteController;

use App\Http\Controllers\LibraryPaymentSettingController;
use App\Http\Controllers\PaymentController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/borrowings', [BorrowingController::class, 'index']);
    Route::get('/borrowings/{id}', [BorrowingController::class, 'show']);
    Route::put('/borrowings/{id}', [BorrowingController::class, 'update']);

    Route::post('addtofavourite/{bookId}', [FavouriteController::class, 'toggle']);
    Route::get('show/favourite', [FavouriteController::class, 'index']);

});
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/borrowings', [BorrowingController::class, 'store']);
});
Route::get('showall', [CategoryController::class, 'showall']);
Route::post('addCategory', [CategoryController::class, 'store']);
Route::delete('deleteCategory/{categoryId}', [CategoryController::class, 'delete']);

Route::get('/books/category/{categoryId}', [BookController::class, 'byCategory']);
Route::get('/books/search', [BookController::class, 'search']);
Route::apiResource('books', BookController::class);
Route::get('/payment-settings', [LibraryPaymentSettingController::class, 'show']);

Route::middleware(['auth:sanctum'])->group(function () {
    Route::put('/owner/payment-settings', [LibraryPaymentSettingController::class, 'update']);
    Route::post('/borrowings/{borrowingId}/payment', [PaymentController::class, 'store']);
Route::get('/owner/payments', [PaymentController::class, 'index']);
Route::put('/owner/payments/{paymentId}/review', [PaymentController::class, 'review']);
});