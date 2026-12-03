<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\CategoriaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $categoria_pai_id
 * @property string $nome
 * @property string $slug
 * @property string|null $descricao
 * @property bool $ativo
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read int|null $subcategorias_count
 * @property-read int|null $produtos_count
 * @property-read Categoria|null $categoriaPai
 * @property-read Collection<int, Categoria> $subcategorias
 * @property-read Collection<int, Produto> $produtos
 */
#[Fillable(['categoria_pai_id', 'nome', 'slug', 'descricao', 'ativo'])]
class Categoria extends Model
{
    /** @use HasFactory<CategoriaFactory> */
    use HasFactory;

    protected $table = 'categorias';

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
     * @return BelongsTo<Categoria, $this>
     */
    public function categoriaPai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'categoria_pai_id');
    }

    /**
     * @return HasMany<Categoria, $this>
     */
    public function subcategorias(): HasMany
    {
        return $this->hasMany(self::class, 'categoria_pai_id');
    }

    /**
     * @return HasMany<Produto, $this>
     */
    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class, 'categoria_id');
    }
}
