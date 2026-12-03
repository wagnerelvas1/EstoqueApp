<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\UnidadeMedidaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nome
 * @property string $sigla
 * @property bool $permite_fracionamento
 * @property int $casas_decimais
 * @property bool $ativo
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read int|null $produtos_count
 * @property-read Collection<int, Produto> $produtos
 */
#[Fillable(['nome', 'sigla', 'permite_fracionamento', 'casas_decimais', 'ativo'])]
class UnidadeMedida extends Model
{
    /** @use HasFactory<UnidadeMedidaFactory> */
    use HasFactory;

    protected $table = 'unidades_medida';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'permite_fracionamento' => false,
        'casas_decimais' => 0,
        'ativo' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permite_fracionamento' => 'boolean',
            'casas_decimais' => 'integer',
            'ativo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Produto, $this>
     */
    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class, 'unidade_medida_id');
    }
}
