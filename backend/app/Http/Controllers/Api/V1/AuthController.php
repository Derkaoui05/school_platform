<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AuditLogService;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        try {
            $user = $this->authService->attemptWebLogin(
                $validated['email'],
                $validated['password'],
                (bool) ($validated['remember'] ?? false),
            );
        } catch (AuthenticationException) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => __('Identifiants invalides ou compte désactivé.'),
                    'details' => [],
                ],
            ], 401);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'data' => new UserResource($user),
        ]);
    }

    public function token(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        try {
            $result = $this->authService->createMobileToken(
                $validated['email'],
                $validated['password'],
                $validated['device_name'] ?? 'mobile',
            );
        } catch (AuthenticationException) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => __('Identifiants invalides ou compte désactivé.'),
                    'details' => [],
                ],
            ], 401);
        }

        return response()->json([
            'data' => [
                'token' => $result['token'],
                'token_type' => 'Bearer',
                'user' => new UserResource($result['user']),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            $currentToken = $user->currentAccessToken();
            if ($currentToken && method_exists($currentToken, 'delete')) {
                $currentToken->delete();
            }

            $this->auditLogService->log($user, $user, 'logout');
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'data' => ['message' => __('Déconnexion réussie.')],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['professor', 'student']);

        return response()->json([
            'data' => new UserResource($user),
        ]);
    }

    public function updateLocale(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:fr,en,ar'],
        ]);

        $user = $this->authService->updateLocale($request->user(), $validated['locale']);

        return response()->json([
            'data' => new UserResource($user->load(['professor', 'student'])),
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink($validated);

        return response()->json([
            'data' => [
                'message' => __('Si cette adresse existe, un lien de réinitialisation a été envoyé.'),
            ],
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $validated,
            function ($user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'error' => [
                    'code' => 'PASSWORD_RESET_FAILED',
                    'message' => __($status),
                    'details' => [],
                ],
            ], 422);
        }

        return response()->json([
            'data' => [
                'message' => __('Votre mot de passe a été mis à jour.'),
            ],
        ]);
    }
}
