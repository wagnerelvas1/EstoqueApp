<?php

namespace Database\Factories;

use App\Models\UnidadeMedida;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UnidadeMedida>
 */
class UnidadeMedidaFactory extends Factory
{
    protected $model = UnidadeMedida::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => 'Unidade '.fake()->unique()->word(),
            'sigla' => Str::upper(Str::random(3)).fake()->unique()->numberBetween(10, 999),
            'permite_fracionamento' => false,
            'casas_decimais' => 0,
            'ativo' => true,
        ];
    }

    public function fracionavel(int $casasDecimais = 2): static
    {
        return $this->state(fn (array $attributes): array => [
            'permite_fracionamento' => true,
            'casas_decimais' => max(1, min(4, $casasDecimais)),
        ]);
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ativo' => false,
        ]);
    }
}
