<?php

namespace App\Repositories;

use App\Enums\TipoLocalEstoque;
use App\Models\LocalEstoque;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class LocalEstoqueRepository
{
    /**
     * @param  array{busca?: string, tipo?: string, ativo?: string}  $filters
     * @return LengthAwarePaginator<int, LocalEstoque>
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $busca = trim($filters['busca'] ?? '');
        $tipo = trim($filters['tipo'] ?? '');
        $ativo = trim($filters['ativo'] ?? '');

        return LocalEstoque::query()
            ->withCount(['saldos', 'movimentacoes'])
            ->when($busca !== '', function (Builder $query) use ($busca): void {
                $termo = '%'.$busca.'%';
                $query->where(function (Builder $subQuery) use ($termo): void {
                    $subQuery
                        ->where('nome', 'like', $termo)
                        ->orWhere('codigo', 'like', $termo)
                        ->orWhere('endereco', 'like', $termo);
                });
            })
            ->when(
                $tipo !== '' && TipoLocalEstoque::tryFrom($tipo) !== null,
                fn (Builder $query): Builder => $query->where('tipo', $tipo),
            )
            ->when(
                $ativo === '1' || $ativo === '0',
                fn (Builder $query): Builder => $query->where('ativo', $ativo === '1'),
            )
            ->orderByDesc('padrao')
            ->orderBy('nome')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array{total: int, ativos: int, inativos: int, permitem_saldo_negativo: int, padrao_nome: string|null, padrao_codigo: string|null}
     */
    public function summaryCounts(): array
    {
        $total = LocalEstoque::query()->count();
        $ativos = LocalEstoque::query()->where('ativo', true)->count();
        $permitemNegativo = LocalEstoque::query()
            ->where('ativo', true)
            ->where('permite_saldo_negativo', true)
            ->count();
        $padrao = LocalEstoque::query()
            ->where('padrao', true)
            ->first(['nome', 'codigo']);

        return [
            'total' => $total,
            'ativos' => $ativos,
            'inativos' => max(0, $total - $ativos),
            'permitem_saldo_negativo' => $permitemNegativo,
            'padrao_nome' => $padrao?->nome,
            'padrao_codigo' => $padrao?->codigo,
        ];
    }

    public function lockActiveAndDefaultRows(): void
    {
        LocalEstoque::query()
            ->where(static function (Builder $query): void {
                $query->where('ativo', true)->orWhere('padrao', true);
            })
            ->lockForUpdate()
            ->get(['id', 'ativo', 'padrao']);
    }

    public function findOrFailForUpdate(int $id): LocalEstoque
    {
        return LocalEstoque::query()
            ->lockForUpdate()
            ->findOrFail($id);
    }

    public function existsAtivoPadrao(?int $exceptId = null): bool
    {
        return LocalEstoque::query()
            ->where('ativo', true)
            ->where('padrao', true)
            ->when(
                $exceptId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $exceptId),
            )
            ->exists();
    }

    public function existsOutroAtivo(int $exceptId): bool
    {
        return LocalEstoque::query()
            ->where('ativo', true)
            ->where('id', '!=', $exceptId)
            ->exists();
    }

    public function clearPadraoExcept(?int $exceptId = null): void
    {
        LocalEstoque::query()
            ->where('padrao', true)
            ->when(
                $exceptId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $exceptId),
            )
            ->update(['padrao' => false]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): LocalEstoque
    {
        return LocalEstoque::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(LocalEstoque $localEstoque, array $attributes): LocalEstoque
    {
        $localEstoque->update($attributes);

        return $localEstoque->refresh();
    }

    public function hasSaldos(LocalEstoque $localEstoque): bool
    {
        return $localEstoque->saldos()->exists();
    }

    public function hasMovimentacoes(LocalEstoque $localEstoque): bool
    {
        return $localEstoque->movimentacoes()->exists();
    }

    public function delete(LocalEstoque $localEstoque): void
    {
        $localEstoque->delete();
    }
}
