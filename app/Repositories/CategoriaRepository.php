<?php

namespace App\Repositories;

use App\Models\Categoria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class CategoriaRepository
{
    /**
     * @param  array{busca?: string, ativo?: string}  $filters
     * @return Collection<int, Categoria>
     */
    public function listFiltered(array $filters = []): Collection
    {
        $busca = trim($filters['busca'] ?? '');
        $ativo = trim($filters['ativo'] ?? '');

        return Categoria::query()
            ->with('categoriaPai')
            ->withCount([
                'subcategorias',
                'produtos' => static function (Builder $query): void {
                    $query->withoutGlobalScope(SoftDeletingScope::class);
                },
            ])
            ->when($busca !== '', function (Builder $query) use ($busca): void {
                $termo = '%'.$busca.'%';
                $query->where(function (Builder $subQuery) use ($termo): void {
                    $subQuery
                        ->where('nome', 'like', $termo)
                        ->orWhere('slug', 'like', $termo);
                });
            })
            ->when(
                $ativo === '1' || $ativo === '0',
                fn (Builder $query): Builder => $query->where('ativo', $ativo === '1'),
            )
            ->orderBy('nome')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Categoria>
     */
    public function listAllOrdered(): Collection
    {
        return Categoria::query()
            ->orderBy('nome')
            ->orderBy('id')
            ->get(['id', 'categoria_pai_id', 'nome', 'slug', 'ativo']);
    }

    /**
     * @return array<int, int|null>
     */
    public function parentMap(): array
    {
        /** @var array<int, int|null> $map */
        $map = [];

        foreach (Categoria::query()->get(['id', 'categoria_pai_id']) as $categoria) {
            $map[$categoria->id] = $categoria->categoria_pai_id;
        }

        return $map;
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Categoria::query()
            ->where('slug', $slug)
            ->when(
                $ignoreId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $ignoreId),
            )
            ->exists();
    }

    /**
     * @return array{total: int, ativas: int, inativas: int, raizes: int, subcategorias: int}
     */
    public function summaryCounts(): array
    {
        $total = Categoria::query()->count();
        $ativas = Categoria::query()->where('ativo', true)->count();
        $raizes = Categoria::query()->whereNull('categoria_pai_id')->count();

        return [
            'total' => $total,
            'ativas' => $ativas,
            'inativas' => max(0, $total - $ativas),
            'raizes' => $raizes,
            'subcategorias' => max(0, $total - $raizes),
        ];
    }

    public function countDirectSubcategorias(Categoria $categoria): int
    {
        return $categoria->subcategorias()->count();
    }

    public function countLinkedProdutos(Categoria $categoria): int
    {
        return $categoria->produtos()
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->count();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Categoria
    {
        return Categoria::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Categoria $categoria, array $attributes): Categoria
    {
        $categoria->update($attributes);

        return $categoria->refresh();
    }

    public function delete(Categoria $categoria): void
    {
        $categoria->delete();
    }
}
