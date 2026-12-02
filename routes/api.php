<?php

use App\Http\Controllers\admin\AdminAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\cartController;
use App\Http\Controllers\MainController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\UserAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/user/register', [UserAuthController::class, 'Register']);
Route::post('user/login', [UserAuthController::class, 'Authenticate']);

Route::post('/admin/register', [AdminAuthController::class, 'Register']);
Route::post('admin/login', [AdminAuthController::class, 'Authenticate']);

Route::get('/Fproduct', [MainController::class, 'getFeatureProduct']);
Route::get('Fcategory', [MainController::class, 'getCategories']);
Route::get('/products-by-category/{id}', [MainController::class, 'getProductsByCategory']);

Route::middleware('auth:sanctum')->prefix('cart')->group(function () {
    Route::get('/', [cartController::class, 'fetchCartItem']);
    Route::post('/', [cartController::class, 'addtocart']);
    Route::put('/items/{cartItem}', [cartController::class, 'UpdateCartitem']);
    Route::delete('/items/{cartItem}', [cartController::class, 'RemoveCartitem']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);

    Route::get('/admin/orders', [AdminOrderController::class, 'index']);
    Route::patch('/admin/orders/{order}/status', [AdminOrderController::class, 'updateStatus']);
});

Route::prefix('admin/categories')->group(function () {
    Route::get('/', [CategoryController::class, 'index']);
    Route::post('/', [CategoryController::class, 'store']);
    Route::get('/{id}', [CategoryController::class, 'show']);
    Route::post('/{id}', [CategoryController::class, 'update']); // POST use karna zaroori hai multipart/form-data ke sath
    Route::delete('/{id}', [CategoryController::class, 'destroy']);
});

Route::get('admin/products', [ProductController::class, 'index']);         // Get all products
Route::post('admin/products', [ProductController::class, 'store']);        // Create new product
Route::get('admin/products/{id}', [ProductController::class, 'show']);     // Show single product
Route::put('admin/products/{id}', [ProductController::class, 'update']);   // Update product
Route::delete('admin/products/{id}', [ProductController::class, 'destroy']); // Delete product
