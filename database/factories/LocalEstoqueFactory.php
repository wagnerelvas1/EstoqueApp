<?php

namespace Database\Factories;

use App\Enums\TipoLocalEstoque;
use App\Models\LocalEstoque;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LocalEstoque>
 */
class LocalEstoqueFactory extends Factory
{
    protected $model = LocalEstoque::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => 'Local '.fake()->city(),
            'codigo' => 'LOC-'.Str::upper(Str::random(4)).'-'.fake()->unique()->numberBetween(100, 9999),
            'tipo' => TipoLocalEstoque::Deposito,
            'descricao' => fake()->sentence(),
            'endereco' => fake()->streetAddress(),
            'padrao' => false,
            'permite_saldo_negativo' => false,
            'ativo' => true,
        ];
    }

    public function padrao(): static
    {
        return $this->state(fn (array $attributes): array => [
            'padrao' => true,
        ]);
    }

    public function permiteSaldoNegativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'permite_saldo_negativo' => true,
        ]);
    }

    public function assistencia(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => TipoLocalEstoque::Assistencia,
        ]);
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ativo' => false,
        ]);
    }
}
