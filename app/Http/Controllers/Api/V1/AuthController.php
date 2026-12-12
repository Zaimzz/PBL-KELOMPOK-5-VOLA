<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Kredensial tidak valid.',
            ], 401);
        }

        if ($user->status !== UserStatus::Active) {
            return response()->json([
                'message' => 'Akun Anda sedang tidak aktif.',
            ], 403);
        }

        if (! $user->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Verifikasi alamat email Anda sebelum masuk.',
            ], 403);
        }

        $abilities = match ($user->role) {
            UserRole::Volunteer => ['events:read', 'applications:read', 'applications:write'],
            UserRole::Eo => ['events:read', 'events:write'],
            UserRole::Admin => ['events:read', 'events:write', 'applications:read'],
            default => ['events:read'],
        };

        $deviceName = $data['device_name'] ?? 'vola-api-client';
        $plainTextToken = $user->createToken($deviceName, $abilities)->plainTextToken;

        return response()->json([
            'token' => $plainTextToken,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }

    public function logoutAll(Request $request): Response
    {
        $request->user()->tokens()->delete();

        return response()->noContent();
    }
}
