<?php

namespace App\Models;

use App\Enums\TipoProduto;
use Carbon\CarbonInterface;
use Database\Factories\ProdutoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int|null $categoria_id
 * @property int $unidade_medida_id
 * @property int|null $fornecedor_padrao_id
 * @property string $nome
 * @property string $slug
 * @property string $sku
 * @property string|null $codigo_barras
 * @property TipoProduto $tipo
 * @property string|null $marca
 * @property string|null $modelo
 * @property string|null $descricao
 * @property numeric-string $preco_custo
 * @property numeric-string|null $preco_venda
 * @property numeric-string $estoque_minimo
 * @property numeric-string|null $estoque_maximo
 * @property bool $controla_estoque
 * @property bool $exige_numero_serie
 * @property array<string, mixed>|null $atributos
 * @property bool $ativo
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read numeric-string|int|float|null $saldos_sum_quantidade
 * @property-read numeric-string|int|float|null $saldos_sum_quantidade_reservada
 * @property-read int|null $saldos_count
 * @property-read int|null $movimentacoes_count
 * @property-read Categoria|null $categoria
 * @property-read UnidadeMedida $unidadeMedida
 * @property-read Fornecedor|null $fornecedorPadrao
 * @property-read Collection<int, SaldoEstoque> $saldos
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoes
 */
#[Fillable([
    'categoria_id',
    'unidade_medida_id',
    'fornecedor_padrao_id',
    'nome',
    'slug',
    'sku',
    'codigo_barras',
    'tipo',
    'marca',
    'modelo',
    'descricao',
    'preco_custo',
    'preco_venda',
    'estoque_minimo',
    'estoque_maximo',
    'controla_estoque',
    'exige_numero_serie',
    'atributos',
    'ativo',
])]
class Produto extends Model
{
    /** @use HasFactory<ProdutoFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'produtos';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tipo' => 'produto',
        'preco_custo' => '0.0000',
        'estoque_minimo' => '0.0000',
        'controla_estoque' => true,
        'exige_numero_serie' => false,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoProduto::class,
            'preco_custo' => 'decimal:4',
            'preco_venda' => 'decimal:2',
            'estoque_minimo' => 'decimal:4',
            'estoque_maximo' => 'decimal:4',
            'controla_estoque' => 'boolean',
            'exige_numero_serie' => 'boolean',
            'atributos' => 'array',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    /**
     * @return BelongsTo<UnidadeMedida, $this>
     */
    public function unidadeMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadeMedida::class, 'unidade_medida_id');
    }

    /**
     * @return BelongsTo<Fornecedor, $this>
     */
    public function fornecedorPadrao(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class, 'fornecedor_padrao_id');
    }

    /**
     * @return HasMany<SaldoEstoque, $this>
     */
    public function saldos(): HasMany
    {
        return $this->hasMany(SaldoEstoque::class, 'produto_id');
    }

    /**
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class, 'produto_id');
    }
}
