<?php

namespace Database\Factories;

use App\Enums\TipoMovimentacaoEstoque;
use App\Models\LocalEstoque;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MovimentacaoEstoque>
 */
class MovimentacaoEstoqueFactory extends Factory
{
    protected $model = MovimentacaoEstoque::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo_operacao' => (string) Str::uuid(),
            'produto_id' => Produto::factory(),
            'local_estoque_id' => LocalEstoque::factory(),
            'fornecedor_id' => null,
            'usuario_id' => User::factory(),
            'movimentacao_origem_id' => null,
            'tipo' => TipoMovimentacaoEstoque::Entrada,
            'quantidade' => '10.0000',
            'saldo_anterior' => '0.0000',
            'saldo_resultante' => '10.0000',
            'reservado_anterior' => '0.0000',
            'reservado_resultante' => '0.0000',
            'custo_unitario' => '25.5000',
            'documento_referencia' => 'DOC-001',
            'referencia_tipo' => null,
            'referencia_id' => null,
            'motivo' => 'Carga inicial de estoque',
            'observacoes' => null,
            'metadados' => null,
            'ocorrido_em' => now(),
        ];
    }

    public function saida(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => TipoMovimentacaoEstoque::Saida,
            'quantidade' => '2.0000',
            'saldo_anterior' => '10.0000',
            'saldo_resultante' => '8.0000',
            'motivo' => 'Saída operacional',
        ]);
    }

    public function estorno(MovimentacaoEstoque $origem): static
    {
        return $this->state(fn (array $attributes): array => [
            'produto_id' => $origem->produto_id,
            'local_estoque_id' => $origem->local_estoque_id,
            'movimentacao_origem_id' => $origem->id,
            'tipo' => TipoMovimentacaoEstoque::Estorno,
            'quantidade' => $origem->quantidade,
            'saldo_anterior' => $origem->saldo_resultante,
            'saldo_resultante' => $origem->saldo_anterior,
            'motivo' => 'Estorno auditável de movimentação',
        ]);
    }
}
