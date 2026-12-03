<?php

namespace App\Models;

use App\Enums\TipoMovimentacaoEstoque;
use Carbon\CarbonInterface;
use Database\Factories\MovimentacaoEstoqueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $codigo_operacao
 * @property int $produto_id
 * @property int $local_estoque_id
 * @property int|null $fornecedor_id
 * @property int|null $usuario_id
 * @property int|null $movimentacao_origem_id
 * @property TipoMovimentacaoEstoque $tipo
 * @property numeric-string $quantidade
 * @property numeric-string $saldo_anterior
 * @property numeric-string $saldo_resultante
 * @property numeric-string $reservado_anterior
 * @property numeric-string $reservado_resultante
 * @property numeric-string|null $custo_unitario
 * @property string|null $documento_referencia
 * @property string|null $referencia_tipo
 * @property int|null $referencia_id
 * @property string $motivo
 * @property string|null $observacoes
 * @property array<string, mixed>|null $metadados
 * @property CarbonInterface $ocorrido_em
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Produto $produto
 * @property-read LocalEstoque $localEstoque
 * @property-read Fornecedor|null $fornecedor
 * @property-read User|null $usuario
 * @property-read MovimentacaoEstoque|null $movimentacaoOrigem
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoesDerivadas
 */
#[Fillable([
    'codigo_operacao',
    'produto_id',
    'local_estoque_id',
    'fornecedor_id',
    'usuario_id',
    'movimentacao_origem_id',
    'tipo',
    'quantidade',
    'saldo_anterior',
    'saldo_resultante',
    'reservado_anterior',
    'reservado_resultante',
    'custo_unitario',
    'documento_referencia',
    'referencia_tipo',
    'referencia_id',
    'motivo',
    'observacoes',
    'metadados',
    'ocorrido_em',
])]
class MovimentacaoEstoque extends Model
{
    /** @use HasFactory<MovimentacaoEstoqueFactory> */
    use HasFactory;

    protected $table = 'movimentacoes_estoque';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reservado_anterior' => '0.0000',
        'reservado_resultante' => '0.0000',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimentacaoEstoque::class,
            'quantidade' => 'decimal:4',
            'saldo_anterior' => 'decimal:4',
            'saldo_resultante' => 'decimal:4',
            'reservado_anterior' => 'decimal:4',
            'reservado_resultante' => 'decimal:4',
            'custo_unitario' => 'decimal:4',
            'referencia_id' => 'integer',
            'metadados' => 'array',
            'ocorrido_em' => 'datetime',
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
     * @return BelongsTo<Fornecedor, $this>
     */
    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class, 'fornecedor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /**
     * @return BelongsTo<MovimentacaoEstoque, $this>
     */
    public function movimentacaoOrigem(): BelongsTo
    {
        return $this->belongsTo(self::class, 'movimentacao_origem_id');
    }

    /**
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoesDerivadas(): HasMany
    {
        return $this->hasMany(self::class, 'movimentacao_origem_id');
    }
}
