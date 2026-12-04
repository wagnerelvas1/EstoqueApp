<?php

namespace App\Repositories;

use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

class ProdutoRepository
{
    /**
     * Paginate catalog products with eager-loaded relations and balance aggregates (zero N+1).
     *
     * @param  array{
     *     busca?: string,
     *     categoria_ids?: list<int>,
     *     tipo?: string,
     *     fornecedor_padrao_id?: int|null,
     *     controla_estoque?: string,
     *     exige_numero_serie?: string,
     *     status?: string
     * }  $filters
     * @return LengthAwarePaginator<int, Produto>
     */
    public function paginate(array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $busca = trim($filters['busca'] ?? '');
        $categoriaIds = $filters['categoria_ids'] ?? [];
        $tipo = trim($filters['tipo'] ?? '');
        $fornecedorId = $filters['fornecedor_padrao_id'] ?? null;
        $controlaEstoque = trim($filters['controla_estoque'] ?? '');
        $exigeSerie = trim($filters['exige_numero_serie'] ?? '');
        $status = trim($filters['status'] ?? '');

        $query = match ($status) {
            'arquivados' => Produto::onlyTrashed(),
            default => Produto::query(),
        };

        return $query
            ->with([
                'categoria:id,categoria_pai_id,nome,slug',
                'unidadeMedida:id,nome,sigla,permite_fracionamento,casas_decimais',
                'fornecedorPadrao' => static function (BelongsTo $relation): void {
                    $relation->withTrashed()->select([
                        'id',
                        'nome',
                        'nome_fantasia',
                        'documento',
                        'ativo',
                        'deleted_at',
                    ]);
                },
            ])
            ->withSum('saldos', 'quantidade')
            ->withSum('saldos', 'quantidade_reservada')
            ->when($busca !== '', function (Builder $subQuery) use ($busca): void {
                $termo = '%'.$busca.'%';
                $subQuery->where(function (Builder $inner) use ($termo): void {
                    $inner
                        ->where('nome', 'like', $termo)
                        ->orWhere('sku', 'like', $termo)
                        ->orWhere('codigo_barras', 'like', $termo)
                        ->orWhere('marca', 'like', $termo)
                        ->orWhere('modelo', 'like', $termo);
                });
            })
            ->when(
                $categoriaIds !== [],
                fn (Builder $subQuery): Builder => $subQuery->whereIn('categoria_id', $categoriaIds),
            )
            ->when(
                $tipo !== '',
                fn (Builder $subQuery): Builder => $subQuery->where('tipo', $tipo),
            )
            ->when(
                $fornecedorId !== null,
                fn (Builder $subQuery): Builder => $subQuery->where('fornecedor_padrao_id', $fornecedorId),
            )
            ->when(
                $controlaEstoque === '1' || $controlaEstoque === '0',
                fn (Builder $subQuery): Builder => $subQuery->where('controla_estoque', $controlaEstoque === '1'),
            )
            ->when(
                $exigeSerie === '1' || $exigeSerie === '0',
                fn (Builder $subQuery): Builder => $subQuery->where('exige_numero_serie', $exigeSerie === '1'),
            )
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
     * @return array{total: int, ativos: int, inativos: int, arquivados: int, com_serie: int, sem_preco_venda: int}
     */
    public function summaryCounts(): array
    {
        $total = Produto::query()->count();
        $ativos = Produto::query()->where('ativo', true)->count();
        $arquivados = Produto::onlyTrashed()->count();
        $comSerie = Produto::query()
            ->where('ativo', true)
            ->where('exige_numero_serie', true)
            ->count();
        $semPrecoVenda = Produto::query()
            ->where('ativo', true)
            ->whereNull('preco_venda')
            ->count();

        return [
            'total' => $total,
            'ativos' => $ativos,
            'inativos' => max(0, $total - $ativos),
            'arquivados' => $arquivados,
            'com_serie' => $comSerie,
            'sem_preco_venda' => $semPrecoVenda,
        ];
    }

    public function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        return Produto::withTrashed()
            ->where('slug', $slug)
            ->when(
                $ignoreId !== null,
                fn (Builder $query): Builder => $query->where('id', '!=', $ignoreId),
            )
            ->exists();
    }

    public function loadFicha360Relations(Produto $produto): Produto
    {
        return $produto->load([
            'categoria',
            'unidadeMedida',
            'fornecedorPadrao' => static function (BelongsTo $relation): void {
                $relation->withTrashed();
            },
            'saldos' => static function (HasMany $relation): void {
                $relation->with('localEstoque')->orderBy('local_estoque_id');
            },
        ])->loadCount('movimentacoes');
    }

    /**
     * @return Collection<int, MovimentacaoEstoque>
     */
    public function listRecentMovimentacoes(Produto $produto, int $limit = 10): Collection
    {
        return $produto->movimentacoes()
            ->with([
                'localEstoque:id,nome,codigo',
                'usuario:id,name',
                'fornecedor' => static function (BelongsTo $relation): void {
                    $relation->withTrashed()->select(['id', 'nome', 'nome_fantasia']);
                },
            ])
            ->orderByDesc('ocorrido_em')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function hasSaldoPositivoOuReservaAtiva(Produto $produto): bool
    {
        return $produto->saldos()
            ->where(function (Builder $query): void {
                $query
                    ->where('quantidade', '>', 0)
                    ->orWhere('quantidade_reservada', '>', 0);
            })
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Produto
    {
        return Produto::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Produto $produto, array $attributes): Produto
    {
        $produto->update($attributes);

        return $produto->refresh();
    }

    public function softDelete(Produto $produto): void
    {
        $produto->delete();
    }

    public function restore(Produto $produto): Produto
    {
        $produto->restore();

        return $produto->refresh();
    }
}
