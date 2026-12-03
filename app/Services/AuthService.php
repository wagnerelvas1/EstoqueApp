<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public const int MAX_ATTEMPTS = 5;

    public const int DECAY_SECONDS = 60;

    public function __construct(
        private readonly UserRepository $userRepository,
    ) {}

    public function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower(trim($email)).'|'.$ip);
    }

    /**
     * Validate credentials, enforce rate limiting and active status, and start authenticated session.
     *
     * @throws ValidationException
     */
    public function authenticate(string $email, string $password, bool $remember, string $ip): User
    {
        $normalizedEmail = Str::lower(trim($email));
        $key = $this->throttleKey($normalizedEmail, $ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => "Muitas tentativas de acesso. Aguarde {$seconds} segundos antes de tentar novamente.",
            ]);
        }

        $user = $this->userRepository->findByEmail($normalizedEmail);

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'As credenciais informadas são inválidas.',
            ]);
        }

        if (! $user->ativo) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'Sua conta está inativa. Solicite a reativação ao administrador.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::guard('web')->login($user, $remember);

        return $user;
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();
    }
}
