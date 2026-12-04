<?php

namespace App\Repositories;

use App\Models\UnidadeMedida;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Pagination\LengthAwarePaginator;

class UnidadeMedidaRepository
{
    /**
     * @param  array{busca?: string, ativo?: string, fracionamento?: string}  $filters
     * @return LengthAwarePaginator<int, UnidadeMedida>
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $busca = trim($filters['busca'] ?? '');
        $ativo = trim($filters['ativo'] ?? '');
        $fracionamento = trim($filters['fracionamento'] ?? '');

        return UnidadeMedida::query()
            ->withCount([
                'produtos' => static function (Builder $query): void {
                    $query->withoutGlobalScope(SoftDeletingScope::class);
                },
            ])
            ->when($busca !== '', function (Builder $query) use ($busca): void {
                $termo = '%'.$busca.'%';
                $query->where(function (Builder $subQuery) use ($termo): void {
                    $subQuery
                        ->where('nome', 'like', $termo)
                        ->orWhere('sigla', 'like', $termo);
                });
            })
            ->when(
                $ativo === '1' || $ativo === '0',
                fn (Builder $query): Builder => $query->where('ativo', $ativo === '1'),
            )
            ->when(
                $fracionamento === '1' || $fracionamento === '0',
                fn (Builder $query): Builder => $query->where('permite_fracionamento', $fracionamento === '1'),
            )
            ->orderBy('sigla')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array{total: int, ativas: int, inativas: int, fracionaveis: int}
     */
    public function summaryCounts(): array
    {
        $total = UnidadeMedida::query()->count();
        $ativas = UnidadeMedida::query()->where('ativo', true)->count();
        $fracionaveis = UnidadeMedida::query()
            ->where('ativo', true)
            ->where('permite_fracionamento', true)
            ->count();

        return [
            'total' => $total,
            'ativas' => $ativas,
            'inativas' => max(0, $total - $ativas),
            'fracionaveis' => $fracionaveis,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): UnidadeMedida
    {
        return UnidadeMedida::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(UnidadeMedida $unidadeMedida, array $attributes): UnidadeMedida
    {
        $unidadeMedida->update($attributes);

        return $unidadeMedida->refresh();
    }

    public function hasProdutos(UnidadeMedida $unidadeMedida): bool
    {
        return $unidadeMedida->produtos()
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->exists();
    }

    public function hasProdutosComNumeroSerie(UnidadeMedida $unidadeMedida): bool
    {
        return $unidadeMedida->produtos()
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->where('exige_numero_serie', true)
            ->exists();
    }

    public function delete(UnidadeMedida $unidadeMedida): void
    {
        $unidadeMedida->delete();
    }

    public function findById(int $id): ?UnidadeMedida
    {
        return UnidadeMedida::query()->find($id);
    }

    /**
     * @return Collection<int, UnidadeMedida>
     */
    public function listActiveForSelect(?int $includeId = null): Collection
    {
        return UnidadeMedida::query()
            ->where(function (Builder $query) use ($includeId): void {
                $query->where('ativo', true);

                if ($includeId !== null) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('sigla')
            ->orderBy('id')
            ->get(['id', 'nome', 'sigla', 'permite_fracionamento', 'casas_decimais', 'ativo']);
    }
}
