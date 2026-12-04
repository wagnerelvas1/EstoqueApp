<?php

namespace App\Repositories;

use App\Models\Fornecedor;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Pagination\LengthAwarePaginator;

class FornecedorRepository
{
    /**
     * @param  array{busca?: string, busca_documento?: string, status?: string}  $filters
     * @return LengthAwarePaginator<int, Fornecedor>
     */
    public function paginate(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $busca = trim($filters['busca'] ?? '');
        $buscaDocumento = trim($filters['busca_documento'] ?? '');
        $status = trim($filters['status'] ?? '');

        $query = match ($status) {
            'arquivados' => Fornecedor::onlyTrashed(),
            default => Fornecedor::query(),
        };

        return $query
            ->withCount([
                'produtosPadrao' => static function (Builder $subQuery): void {
                    $subQuery->withoutGlobalScope(SoftDeletingScope::class);
                },
                'movimentacoes',
            ])
            ->when($busca !== '', function (Builder $subQuery) use ($busca, $buscaDocumento): void {
                $termo = '%'.$busca.'%';
                $subQuery->where(function (Builder $inner) use ($termo, $buscaDocumento): void {
                    $inner
                        ->where('nome', 'like', $termo)
                        ->orWhere('nome_fantasia', 'like', $termo)
                        ->orWhere('documento', 'like', $termo)
                        ->orWhere('email', 'like', $termo)
                        ->orWhere('telefone', 'like', $termo)
                        ->orWhere('cidade', 'like', $termo);

                    if ($buscaDocumento !== '') {
                        $inner->orWhere('documento', 'like', '%'.$buscaDocumento.'%');
                    }
                });
            })
            ->when(
                $status === 'ativos',
                fn (Builder $subQuery): Builder => $subQuery->where('ativo', true),
            )
            ->when(
                $status === 'inativos',
                fn (Builder $subQuery): Builder => $subQuery->where('ativo', false),
            )
            ->orderByDesc('ativo')
            ->orderBy('nome')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array{total: int, ativos: int, inativos: int, arquivados: int, com_produtos: int}
     */
    public function summaryCounts(): array
    {
        $total = Fornecedor::query()->count();
        $ativos = Fornecedor::query()->where('ativo', true)->count();
        $arquivados = Fornecedor::onlyTrashed()->count();
        $comProdutos = Fornecedor::query()
            ->whereHas('produtosPadrao', static function (Builder $query): void {
                $query->withoutGlobalScope(SoftDeletingScope::class);
            })
            ->count();

        return [
            'total' => $total,
            'ativos' => $ativos,
            'inativos' => max(0, $total - $ativos),
            'arquivados' => $arquivados,
            'com_produtos' => $comProdutos,
        ];
    }

    /**
     * @return Collection<int, Fornecedor>
     */
    public function listActiveForSelect(?int $includeId = null): Collection
    {
        return Fornecedor::query()
            ->where(function (Builder $query) use ($includeId): void {
                $query->where('ativo', true);

                if ($includeId !== null) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('nome')
            ->orderBy('id')
            ->get(['id', 'nome', 'nome_fantasia', 'documento', 'ativo']);
    }

    public function loadCounts(Fornecedor $fornecedor): Fornecedor
    {
        return $fornecedor->loadCount([
            'produtosPadrao' => static function (Builder $query): void {
                $query->withoutGlobalScope(SoftDeletingScope::class);
            },
            'movimentacoes',
        ]);
    }

    /**
     * List all products (including archived) where this supplier acts as `fornecedor_padrao` with zero N+1.
     *
     * @return Collection<int, Produto>
     */
    public function listProdutosVinculados(Fornecedor $fornecedor): Collection
    {
        return Produto::withTrashed()
            ->where('fornecedor_padrao_id', $fornecedor->id)
            ->with([
                'categoria:id,nome,slug',
                'unidadeMedida:id,nome,sigla,casas_decimais,permite_fracionamento',
            ])
            ->withSum('saldos', 'quantidade')
            ->withSum('saldos', 'quantidade_reservada')
            ->orderByRaw('deleted_at IS NOT NULL ASC')
            ->orderByDesc('ativo')
            ->orderBy('nome')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Fornecedor
    {
        return Fornecedor::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Fornecedor $fornecedor, array $attributes): Fornecedor
    {
        $fornecedor->update($attributes);

        return $fornecedor->refresh();
    }

    public function softDelete(Fornecedor $fornecedor): void
    {
        $fornecedor->delete();
    }

    public function restore(Fornecedor $fornecedor): Fornecedor
    {
        $fornecedor->restore();

        return $fornecedor->refresh();
    }
}
