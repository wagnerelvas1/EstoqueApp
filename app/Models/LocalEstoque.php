<?php

namespace App\Models;

use App\Enums\TipoLocalEstoque;
use Carbon\CarbonInterface;
use Database\Factories\LocalEstoqueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nome
 * @property string $codigo
 * @property TipoLocalEstoque $tipo
 * @property string|null $descricao
 * @property string|null $endereco
 * @property bool $padrao
 * @property bool $permite_saldo_negativo
 * @property bool $ativo
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read int|null $saldos_count
 * @property-read int|null $movimentacoes_count
 * @property-read Collection<int, SaldoEstoque> $saldos
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoes
 */
#[Fillable([
    'nome',
    'codigo',
    'tipo',
    'descricao',
    'endereco',
    'padrao',
    'permite_saldo_negativo',
    'ativo',
])]
class LocalEstoque extends Model
{
    /** @use HasFactory<LocalEstoqueFactory> */
    use HasFactory;

    protected $table = 'locais_estoque';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tipo' => 'deposito',
        'padrao' => false,
        'permite_saldo_negativo' => false,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoLocalEstoque::class,
            'padrao' => 'boolean',
            'permite_saldo_negativo' => 'boolean',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<SaldoEstoque, $this>
     */
    public function saldos(): HasMany
    {
        return $this->hasMany(SaldoEstoque::class, 'local_estoque_id');
    }

    /**
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class, 'local_estoque_id');
    }
}
