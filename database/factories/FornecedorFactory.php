<?php

namespace Database\Factories;

use App\Models\Fornecedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fornecedor>
 */
class FornecedorFactory extends Factory
{
    protected $model = Fornecedor::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->company(),
            'nome_fantasia' => fake()->companySuffix(),
            'documento' => fake()->unique()->numerify('##############'),
            'inscricao_estadual' => fake()->numerify('#########'),
            'email' => fake()->companyEmail(),
            'telefone' => fake()->numerify('(##) ####-####'),
            'contato_nome' => fake()->name(),
            'cep' => fake()->numerify('#####-###'),
            'endereco' => fake()->streetAddress(),
            'cidade' => fake()->city(),
            'estado' => fake()->lexify('??'),
            'observacoes' => null,
            'ativo' => true,
        ];
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ativo' => false,
        ]);
    }
}
