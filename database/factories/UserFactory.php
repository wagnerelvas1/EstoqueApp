<?php

namespace Database\Factories;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'perfil' => PerfilUsuario::Operador,
            'ativo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Configure user as administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'perfil' => PerfilUsuario::Admin,
        ]);
    }

    /**
     * Configure user as manager.
     */
    public function gestor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'perfil' => PerfilUsuario::Gestor,
        ]);
    }

    /**
     * Configure user as operator.
     */
    public function operador(): static
    {
        return $this->state(fn (array $attributes): array => [
            'perfil' => PerfilUsuario::Operador,
        ]);
    }

    /**
     * Configure user as inactive.
     */
    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ativo' => false,
        ]);
    }
}
