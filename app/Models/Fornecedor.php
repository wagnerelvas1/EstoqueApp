<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\FornecedorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $nome
 * @property string|null $nome_fantasia
 * @property string|null $documento
 * @property string|null $inscricao_estadual
 * @property string|null $email
 * @property string|null $telefone
 * @property string|null $contato_nome
 * @property string|null $cep
 * @property string|null $endereco
 * @property string|null $cidade
 * @property string|null $estado
 * @property string|null $observacoes
 * @property bool $ativo
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read int|null $produtos_padrao_count
 * @property-read int|null $movimentacoes_count
 * @property-read Collection<int, Produto> $produtosPadrao
 * @property-read Collection<int, MovimentacaoEstoque> $movimentacoes
 */
#[Fillable([
    'nome',
    'nome_fantasia',
    'documento',
    'inscricao_estadual',
    'email',
    'telefone',
    'contato_nome',
    'cep',
    'endereco',
    'cidade',
    'estado',
    'observacoes',
    'ativo',
])]
class Fornecedor extends Model
{
    /** @use HasFactory<FornecedorFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'fornecedores';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Produto, $this>
     */
    public function produtosPadrao(): HasMany
    {
        return $this->hasMany(Produto::class, 'fornecedor_padrao_id');
    }

    /**
     * @return HasMany<MovimentacaoEstoque, $this>
     */
    public function movimentacoes(): HasMany
    {
        return $this->hasMany(MovimentacaoEstoque::class, 'fornecedor_id');
    }
}
