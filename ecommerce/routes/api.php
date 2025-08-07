<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\CategoryController;
use App\Http\Controllers\API\ProductController;
use App\Http\Controllers\API\CartController;
use App\Http\Controllers\API\OrderController;
use App\Http\Controllers\API\ReviewController;
use App\Http\Controllers\API\WishlistController;
use App\Http\Controllers\API\UserController;

// Authentication Routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::get('user', [AuthController::class, 'user'])->middleware('auth:sanctum');
    Route::post('refresh', [AuthController::class, 'refresh'])->middleware('auth:sanctum');
});

// Public Routes
Route::prefix('v1')->group(function () {
    // Categories - Public access
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('categories/{category}', [CategoryController::class, 'show']);
    Route::get('categories/{category}/products', [CategoryController::class, 'products']);

    // Products - Public access
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::get('products/search/{query}', [ProductController::class, 'search']);
    Route::get('products/featured', [ProductController::class, 'featured']);
    Route::get('products/trending', [ProductController::class, 'trending']);

    // Product Reviews - Public read access
    Route::get('products/{product}/reviews', [ReviewController::class, 'index']);
});

// Protected Routes (Requires Authentication)
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    // User Profile
    Route::get('profile', [UserController::class, 'profile']);
    Route::put('profile', [UserController::class, 'updateProfile']);
    Route::post('profile/avatar', [UserController::class, 'updateAvatar']);

    // Cart Management
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'index']);
        Route::post('add', [CartController::class, 'add']);
        Route::put('update/{cartItem}', [CartController::class, 'update']);
        Route::delete('remove/{cartItem}', [CartController::class, 'remove']);
        Route::delete('clear', [CartController::class, 'clear']);
        Route::get('count', [CartController::class, 'count']);
        Route::get('total', [CartController::class, 'total']);
    });

    // Wishlist Management
    Route::prefix('wishlist')->group(function () {
        Route::get('/', [WishlistController::class, 'index']);
        Route::post('add/{product}', [WishlistController::class, 'add']);
        Route::delete('remove/{product}', [WishlistController::class, 'remove']);
        Route::get('check/{product}', [WishlistController::class, 'check']);
    });

    // Order Management
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store']);
        Route::get('{order}', [OrderController::class, 'show']);
        Route::put('{order}/cancel', [OrderController::class, 'cancel']);
        Route::get('{order}/track', [OrderController::class, 'track']);
    });

    // Product Reviews
    Route::prefix('reviews')->group(function () {
        Route::post('products/{product}', [ReviewController::class, 'store']);
        Route::put('{review}', [ReviewController::class, 'update']);
        Route::delete('{review}', [ReviewController::class, 'destroy']);
        Route::get('my-reviews', [ReviewController::class, 'userReviews']);
    });
});

// Admin Routes (Requires Admin Role)
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    // Category Management
    Route::prefix('categories')->group(function () {
        Route::post('/', [CategoryController::class, 'store']);
        Route::put('{category}', [CategoryController::class, 'update']);
        Route::delete('{category}', [CategoryController::class, 'destroy']);
    });

    // Product Management
    Route::prefix('products')->group(function () {
        Route::post('/', [ProductController::class, 'store']);
        Route::put('{product}', [ProductController::class, 'update']);
        Route::delete('{product}', [ProductController::class, 'destroy']);
        Route::post('{product}/images', [ProductController::class, 'uploadImages']);
        Route::delete('{product}/images/{image}', [ProductController::class, 'deleteImage']);
        Route::put('{product}/featured', [ProductController::class, 'toggleFeatured']);
        Route::put('{product}/status', [ProductController::class, 'updateStatus']);
    });

    // Order Management
    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'adminIndex']);
        Route::put('{order}/status', [OrderController::class, 'updateStatus']);
        Route::get('statistics', [OrderController::class, 'statistics']);
    });

    // User Management
    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('{user}', [UserController::class, 'show']);
        Route::put('{user}/status', [UserController::class, 'updateStatus']);
    });
});
