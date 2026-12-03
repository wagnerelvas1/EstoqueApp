<?php

namespace App\Services;

use App\Enums\TipoLocalEstoque;
use App\Models\LocalEstoque;
use App\Repositories\LocalEstoqueRepository;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocalEstoqueService
{
    public function __construct(
        private readonly LocalEstoqueRepository $localEstoqueRepository,
    ) {}

    public function normalizeCodigo(string $codigo): string
    {
        $normalizado = preg_replace('/\s+/', '-', mb_strtoupper(trim($codigo)));

        return is_string($normalizado) ? $normalizado : mb_strtoupper(trim($codigo));
    }

    /**
     * @param  array{
     *     nome: string,
     *     codigo: string,
     *     tipo: string,
     *     descricao: string|null,
     *     endereco: string|null,
     *     padrao: bool,
     *     permite_saldo_negativo: bool,
     *     ativo: bool
     * }  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): LocalEstoque
    {
        if (! $data['ativo'] && $data['padrao']) {
            throw ValidationException::withMessages([
                'padrao' => 'Um local de estoque inativo não pode ser definido como local padrão.',
            ]);
        }

        return DB::transaction(function () use ($data): LocalEstoque {
            $this->localEstoqueRepository->lockActiveAndDefaultRows();

            $jaExistePadraoAtivo = $this->localEstoqueRepository->existsAtivoPadrao();
            $padraoEfetivo = $data['ativo'] && ($data['padrao'] || ! $jaExistePadraoAtivo);

            if ($padraoEfetivo) {
                $this->localEstoqueRepository->clearPadraoExcept(null);
            }

            return $this->localEstoqueRepository->create([
                'nome' => trim($data['nome']),
                'codigo' => $this->normalizeCodigo($data['codigo']),
                'tipo' => TipoLocalEstoque::from($data['tipo']),
                'descricao' => $this->normalizeOptionalText($data['descricao']),
                'endereco' => $this->normalizeOptionalText($data['endereco']),
                'padrao' => $padraoEfetivo,
                'permite_saldo_negativo' => $data['permite_saldo_negativo'],
                'ativo' => $data['ativo'],
            ]);
        });
    }

    /**
     * @param  array{
     *     nome: string,
     *     codigo: string,
     *     tipo: string,
     *     descricao: string|null,
     *     endereco: string|null,
     *     padrao: bool,
     *     permite_saldo_negativo: bool,
     *     ativo: bool
     * }  $data
     *
     * @throws ValidationException
     */
    public function update(LocalEstoque $localEstoque, array $data): LocalEstoque
    {
        return DB::transaction(function () use ($localEstoque, $data): LocalEstoque {
            $this->localEstoqueRepository->lockActiveAndDefaultRows();
            $atual = $this->localEstoqueRepository->findOrFailForUpdate($localEstoque->id);

            if ($atual->padrao && ! $data['ativo']) {
                throw ValidationException::withMessages([
                    'ativo' => 'Não é possível inativar o local de estoque padrão vigente. Defina outro local ativo como padrão antes de inativá-lo.',
                ]);
            }

            if (! $data['ativo'] && $data['padrao']) {
                throw ValidationException::withMessages([
                    'padrao' => 'Um local de estoque inativo não pode ser definido como local padrão.',
                ]);
            }

            if ($atual->padrao && ! $data['padrao']) {
                throw ValidationException::withMessages([
                    'padrao' => 'Não é possível desmarcar o local padrão vigente diretamente. Defina outro local ativo como padrão para substituí-lo.',
                ]);
            }

            $outroPadraoAtivo = $this->localEstoqueRepository->existsAtivoPadrao($atual->id);
            $padraoEfetivo = $data['ativo'] && ($data['padrao'] || ! $outroPadraoAtivo);

            if ($padraoEfetivo) {
                $this->localEstoqueRepository->clearPadraoExcept($atual->id);
            }

            return $this->localEstoqueRepository->update($atual, [
                'nome' => trim($data['nome']),
                'codigo' => $this->normalizeCodigo($data['codigo']),
                'tipo' => TipoLocalEstoque::from($data['tipo']),
                'descricao' => $this->normalizeOptionalText($data['descricao']),
                'endereco' => $this->normalizeOptionalText($data['endereco']),
                'padrao' => $padraoEfetivo,
                'permite_saldo_negativo' => $data['permite_saldo_negativo'],
                'ativo' => $data['ativo'],
            ]);
        });
    }

    /**
     * @throws DomainException
     */
    public function delete(LocalEstoque $localEstoque): void
    {
        if (
            $this->localEstoqueRepository->hasSaldos($localEstoque)
            || $this->localEstoqueRepository->hasMovimentacoes($localEstoque)
        ) {
            throw new DomainException(
                'Não é possível excluir este local de estoque pois existem saldos ou movimentações vinculadas a ele. Inative o local para preservar a integridade histórica.',
            );
        }

        DB::transaction(function () use ($localEstoque): void {
            $this->localEstoqueRepository->lockActiveAndDefaultRows();
            $atual = $this->localEstoqueRepository->findOrFailForUpdate($localEstoque->id);

            if ($atual->padrao && $this->localEstoqueRepository->existsOutroAtivo($atual->id)) {
                throw new DomainException(
                    'Não é possível excluir o local de estoque padrão vigente enquanto houver outros locais ativos. Defina outro local ativo como padrão antes de removê-lo.',
                );
            }

            $this->localEstoqueRepository->delete($atual);
        });
    }

    private function normalizeOptionalText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
