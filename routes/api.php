<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\WishlistController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureAdminAccount;
use App\Http\Middleware\SetApiContext;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(SetApiContext::class)
    ->group(function (): void {
        Route::prefix('auth')
            ->name('auth.')
            ->middleware('throttle:5,1')
            ->group(function (): void {
                Route::post('/register', [AuthController::class, 'register'])
                    ->name('register');
                Route::post('/login', [AuthController::class, 'login'])
                    ->name('login');
            });

        Route::get('/categories', [CategoryController::class, 'index'])
            ->name('categories.index');
        Route::get('/categories/{slug}', [CategoryController::class, 'show'])
            ->name('categories.show');
        Route::get('/categories/{slug}/filters', [CategoryController::class, 'filters'])
            ->name('categories.filters');
        Route::get('/products', [ProductController::class, 'index'])
            ->name('products.index');
        Route::get('/products/{slug}', [ProductController::class, 'show'])
            ->name('products.show');
        Route::get('/products/{slug}/reviews', [ReviewController::class, 'index'])
            ->name('products.reviews.index');
        Route::post('/coupons/validate', [CouponController::class, 'validateCoupon'])
            ->name('coupons.validate');

        Route::middleware(['auth:sanctum', EnsureActiveAccount::class])->group(function (): void {
            Route::post('/auth/logout', [AuthController::class, 'logout'])
                ->middleware('throttle:10,1')
                ->name('auth.logout');
            Route::get('/user', [AuthController::class, 'user'])
                ->name('user');
            Route::get('/cart', [CartController::class, 'show'])
                ->name('cart.show');
            Route::post('/cart/items', [CartController::class, 'store'])
                ->name('cart.items.store');
            Route::put('/cart/items/{item}', [CartController::class, 'update'])
                ->name('cart.items.update');
            Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])
                ->name('cart.items.destroy');
            Route::delete('/cart', [CartController::class, 'clear'])
                ->name('cart.clear');
            Route::get('/addresses', [AddressController::class, 'index'])
                ->name('addresses.index');
            Route::post('/addresses', [AddressController::class, 'store'])
                ->name('addresses.store');
            Route::put('/addresses/{address}', [AddressController::class, 'update'])
                ->name('addresses.update');
            Route::delete('/addresses/{address}', [AddressController::class, 'destroy'])
                ->name('addresses.destroy');
            Route::post('/checkout', [CheckoutController::class, 'store'])
                ->name('checkout.store');
            Route::get('/orders', [CheckoutController::class, 'index'])
                ->name('orders.index');
            Route::get('/orders/{order}', [CheckoutController::class, 'show'])
                ->name('orders.show');
            Route::get('/wishlist', [WishlistController::class, 'index'])
                ->name('wishlist.index');
            Route::post('/wishlist', [WishlistController::class, 'store'])
                ->name('wishlist.store');
            Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])
                ->name('wishlist.destroy');
            Route::post('/products/{product}/reviews', [ReviewController::class, 'store'])
                ->name('products.reviews.store');
            Route::put('/reviews/{review}', [ReviewController::class, 'update'])
                ->name('reviews.update');
            Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
                ->name('reviews.destroy');
            Route::post('/orders/{order}/payments', [PaymentController::class, 'initiate'])
                ->name('orders.payments.store');
        });
        Route::post('/payments/webhook', [PaymentController::class, 'webhook'])
            ->name('payments.webhook');

        Route::middleware(['auth:sanctum', EnsureActiveAccount::class, EnsureAdminAccount::class])
            ->prefix('admin')
            ->name('admin.')
            ->group(function (): void {
                Route::get('/dashboard', [AdminController::class, 'dashboard'])
                    ->name('dashboard');
                Route::get('/orders', [AdminController::class, 'orders'])
                    ->name('orders.index');
                Route::patch('/orders/{order}/status', [AdminController::class, 'updateOrderStatus'])
                    ->name('orders.status');
                Route::patch('/orders/{order}/payment', [AdminController::class, 'updatePaymentStatus'])
                    ->name('orders.payment');
                Route::get('/users', [AdminController::class, 'users'])
                    ->name('users.index');
                Route::patch('/users/{user}/status', [AdminController::class, 'updateUserStatus'])
                    ->name('users.status');
                Route::get('/coupons', [AdminController::class, 'coupons'])
                    ->name('coupons.index');
                Route::post('/coupons', [AdminController::class, 'storeCoupon'])
                    ->name('coupons.store');
                Route::post('/uploads/image', [AdminController::class, 'uploadImage'])
                    ->name('uploads.image');
                Route::post('/orders/{order}/refund', [PaymentController::class, 'refund'])
                    ->name('orders.refund');
                Route::post('/categories', [AdminController::class, 'storeCategory'])
                    ->name('categories.store');
                Route::post('/products', [AdminController::class, 'storeProduct'])
                    ->name('products.store');
            });
    });
