<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\UpdateUserStatusRequest;
use App\Http\Resources\Api\V1\Admin\AdminUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

final class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()->latest('id')->paginate(20)->withQueryString();

        return AdminUserResource::collection($users)->response();
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();
        $user->forceFill(['is_active' => (bool) $validated['is_active']])->save();

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return (new AdminUserResource($user))->response($request);
    }
}
