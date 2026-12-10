<?php

use App\Http\Middleware\SetApiContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(SetApiContext::class)
    ->group(function (): void {
        Route::get('/user', function (Request $request): JsonResponse {
            return response()->json([
                'data' => $request->user(),
            ]);
        })->middleware('auth:sanctum')
            ->name('user');
    });
