<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function attemptWebLogin(string $email, string $password, bool $remember = false): User
    {
        $user = $this->validateCredentials($email, $password);

        Auth::guard('web')->login($user, $remember);

        $this->auditLogService->log($user, $user, 'login_web');

        return $user->load(['professor', 'student']);
    }

    public function createMobileToken(string $email, string $password, string $deviceName = 'mobile'): array
    {
        $user = $this->validateCredentials($email, $password);

        $token = $user->createToken($deviceName)->plainTextToken;

        $this->auditLogService->log($user, $user, 'login_token', null, ['device_name' => $deviceName]);

        return [
            'token' => $token,
            'user' => $user->load(['professor', 'student']),
        ];
    }

    public function updateLocale(User $user, string $locale): User
    {
        $old = ['locale' => $user->locale];
        $user->forceFill(['locale' => $locale])->save();

        $this->auditLogService->log($user, $user, 'locale_updated', $old, ['locale' => $locale]);

        return $user;
    }

    public function validateCredentials(string $email, string $password): User
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Invalid credentials.');
        }

        if (! $user->is_active || $user->isArchived()) {
            throw new AuthenticationException('Account disabled or archived.');
        }

        return $user;
    }
}
