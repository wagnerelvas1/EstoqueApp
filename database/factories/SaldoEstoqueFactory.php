<?php

namespace Database\Factories;

use App\Models\LocalEstoque;
use App\Models\Produto;
use App\Models\SaldoEstoque;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SaldoEstoque>
 */
class SaldoEstoqueFactory extends Factory
{
    protected $model = SaldoEstoque::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'produto_id' => Produto::factory(),
            'local_estoque_id' => LocalEstoque::factory(),
            'quantidade' => '10.0000',
            'quantidade_reservada' => '0.0000',
            'custo_medio' => '25.5000',
            'estoque_minimo' => null,
            'localizacao_interna' => 'CORREDOR-A-PRAT-01',
            'ultima_movimentacao_em' => now(),
        ];
    }

    public function comReserva(string $quantidadeReservada = '2.0000'): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantidade_reservada' => $quantidadeReservada,
        ]);
    }

    public function zerado(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantidade' => '0.0000',
            'quantidade_reservada' => '0.0000',
        ]);
    }
}
