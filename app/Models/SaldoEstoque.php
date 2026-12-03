<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\SaldoEstoqueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $produto_id
 * @property int $local_estoque_id
 * @property numeric-string $quantidade
 * @property numeric-string $quantidade_reservada
 * @property numeric-string $custo_medio
 * @property numeric-string|null $estoque_minimo
 * @property string|null $localizacao_interna
 * @property CarbonInterface|null $ultima_movimentacao_em
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read numeric-string $quantidade_disponivel
 * @property-read Produto $produto
 * @property-read LocalEstoque $localEstoque
 */
#[Fillable([
    'produto_id',
    'local_estoque_id',
    'quantidade',
    'quantidade_reservada',
    'custo_medio',
    'estoque_minimo',
    'localizacao_interna',
    'ultima_movimentacao_em',
])]
class SaldoEstoque extends Model
{
    /** @use HasFactory<SaldoEstoqueFactory> */
    use HasFactory;

    protected $table = 'saldos_estoque';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quantidade' => '0.0000',
        'quantidade_reservada' => '0.0000',
        'custo_medio' => '0.0000',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:4',
            'quantidade_reservada' => 'decimal:4',
            'custo_medio' => 'decimal:4',
            'estoque_minimo' => 'decimal:4',
            'ultima_movimentacao_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Produto, $this>
     */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }

    /**
     * @return BelongsTo<LocalEstoque, $this>
     */
    public function localEstoque(): BelongsTo
    {
        return $this->belongsTo(LocalEstoque::class, 'local_estoque_id');
    }

    /**
     * Return available balance (quantidade - quantidade_reservada) with 4 decimal places.
     *
     * @return numeric-string
     */
    public function saldoDisponivel(): string
    {
        return bcsub($this->quantidade, $this->quantidade_reservada, 4);
    }

    /**
     * Read-only accessor for `quantidade_disponivel`.
     *
     * @return Attribute<numeric-string, never>
     */
    protected function quantidadeDisponivel(): Attribute
    {
        return Attribute::get(fn (): string => $this->saldoDisponivel());
    }
}
