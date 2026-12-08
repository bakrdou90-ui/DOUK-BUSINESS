<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\LoginChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ApiLoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(ApiLoginRequest $request): JsonResponse
    {
        $user = $this->auth->validateCredentials(
            $request->string('email'),
            $request->string('password'),
            $request->ip(),
            $request->userAgent(),
            LoginChannel::Api,
        );

        $token = $user->createToken(
            $request->string('device_name'),
            ['*'],
            now()->addDays((int) config('douk.api_token_days')),
        );

        $this->auth->recordSuccessfulLogin($user, $request->ip(), $request->userAgent(), LoginChannel::Api);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => new UserResource($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('auth.logged_out')]);
    }
}
