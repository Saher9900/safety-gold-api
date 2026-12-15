<?php

use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\Admin\CatalogController;
use App\Http\Controllers\Api\V1\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\OrderController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\ContactSettingsController;
use App\Http\Controllers\Api\V1\CouponController as PublicCouponController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\WishlistController;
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
        Route::get('/contact-settings', [ContactSettingsController::class, 'show'])
            ->name('contact-settings.show');
        Route::post('/coupons/validate', [PublicCouponController::class, 'validateCoupon'])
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
                Route::get('/dashboard', DashboardController::class)
                    ->name('dashboard');
                Route::get('/contact-settings', [ContactSettingsController::class, 'show'])
                    ->name('contact-settings.show');
                Route::put('/contact-settings', [ContactSettingsController::class, 'update'])
                    ->name('contact-settings.update');
                Route::get('/orders', [OrderController::class, 'index'])
                    ->name('orders.index');
                Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])
                    ->name('orders.status');
                Route::patch('/orders/{order}/payment', [OrderController::class, 'updatePaymentStatus'])
                    ->name('orders.payment');
                Route::get('/users', [UserController::class, 'index'])
                    ->name('users.index');
                Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
                    ->name('users.status');
                Route::get('/coupons', [AdminCouponController::class, 'index'])
                    ->name('coupons.index');
                Route::post('/coupons', [AdminCouponController::class, 'store'])
                    ->name('coupons.store');
                Route::post('/uploads/image', [CatalogController::class, 'uploadImage'])
                    ->name('uploads.image');
                Route::post('/orders/{order}/refund', [PaymentController::class, 'refund'])
                    ->name('orders.refund');
                Route::post('/categories', [CatalogController::class, 'storeCategory'])
                    ->name('categories.store');
                Route::get('/categories', [CatalogController::class, 'categories'])
                    ->name('categories.index');
                Route::patch('/categories/{category}', [CatalogController::class, 'updateCategory'])
                    ->name('categories.update');
                Route::delete('/categories/{category}', [CatalogController::class, 'destroyCategory'])
                    ->name('categories.destroy');
                Route::post('/products', [CatalogController::class, 'storeProduct'])
                    ->name('products.store');
                Route::get('/products', [CatalogController::class, 'products'])
                    ->name('products.index');
                Route::patch('/products/{product}', [CatalogController::class, 'updateProduct'])
                    ->name('products.update');
                Route::delete('/products/{product}', [CatalogController::class, 'destroyProduct'])
                    ->name('products.destroy');
                Route::get('/brands', [CatalogController::class, 'brands'])
                    ->name('brands.index');
                Route::post('/brands', [CatalogController::class, 'storeBrand'])
                    ->name('brands.store');
                Route::patch('/brands/{brand}', [CatalogController::class, 'updateBrand'])
                    ->name('brands.update');
                Route::delete('/brands/{brand}', [CatalogController::class, 'destroyBrand'])
                    ->name('brands.destroy');
                Route::get('/products/{product}/variants', [CatalogController::class, 'variants'])
                    ->name('products.variants.index');
                Route::post('/products/{product}/variants', [CatalogController::class, 'storeVariant'])
                    ->name('products.variants.store');
                Route::get('/products/{product}/images', [CatalogController::class, 'images'])
                    ->name('products.images.index');
                Route::post('/products/{product}/images', [CatalogController::class, 'storeImage'])
                    ->name('products.images.store');
                Route::delete('/product-images/{image}', [CatalogController::class, 'destroyImage'])
                    ->name('product-images.destroy');
                Route::patch('/variants/{variant}', [CatalogController::class, 'updateVariant'])
                    ->name('variants.update');
                Route::delete('/variants/{variant}', [CatalogController::class, 'destroyVariant'])
                    ->name('variants.destroy');
            });
    });
