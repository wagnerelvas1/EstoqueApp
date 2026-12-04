<?php

namespace App\Services;

use App\Models\Fornecedor;
use App\Models\Produto;
use App\Repositories\FornecedorRepository;
use DomainException;

class FornecedorService
{
    public function __construct(
        private readonly FornecedorRepository $fornecedorRepository,
    ) {}

    /**
     * Sanitize document identifier (CPF, CNPJ, VAT, EIN, or international tax ID)
     * removing punctuation and whitespace while preserving alphanumeric characters in uppercase.
     */
    public static function sanitizeDocumento(?string $documento): ?string
    {
        if ($documento === null) {
            return null;
        }

        $cleaned = preg_replace('/[\s.\-\/]+/', '', mb_strtoupper(trim($documento))) ?? '';

        return $cleaned === '' ? null : $cleaned;
    }

    /**
     * @param  array{
     *     nome: string,
     *     nome_fantasia: string|null,
     *     documento: string|null,
     *     inscricao_estadual: string|null,
     *     email: string|null,
     *     telefone: string|null,
     *     contato_nome: string|null,
     *     cep: string|null,
     *     endereco: string|null,
     *     cidade: string|null,
     *     estado: string|null,
     *     observacoes: string|null,
     *     ativo: bool
     * }  $data
     */
    public function create(array $data): Fornecedor
    {
        return $this->fornecedorRepository->create($this->buildPersistencePayload($data));
    }

    /**
     * @param  array{
     *     nome: string,
     *     nome_fantasia: string|null,
     *     documento: string|null,
     *     inscricao_estadual: string|null,
     *     email: string|null,
     *     telefone: string|null,
     *     contato_nome: string|null,
     *     cep: string|null,
     *     endereco: string|null,
     *     cidade: string|null,
     *     estado: string|null,
     *     observacoes: string|null,
     *     ativo: bool
     * }  $data
     */
    public function update(Fornecedor $fornecedor, array $data): Fornecedor
    {
        return $this->fornecedorRepository->update($fornecedor, $this->buildPersistencePayload($data));
    }

    /**
     * Archive a supplier logically via SoftDeletes preserving product and movement history (RN-007).
     *
     * @throws DomainException
     */
    public function archive(Fornecedor $fornecedor): void
    {
        if ($fornecedor->trashed()) {
            throw new DomainException('Este fornecedor já se encontra arquivado.');
        }

        $this->fornecedorRepository->softDelete($fornecedor);
    }

    /**
     * Restore a previously archived supplier (RN-007).
     *
     * @throws DomainException
     */
    public function restore(Fornecedor $fornecedor): Fornecedor
    {
        if (! $fornecedor->trashed()) {
            throw new DomainException('Apenas fornecedores arquivados podem ser restaurados.');
        }

        return $this->fornecedorRepository->restore($fornecedor);
    }

    /**
     * Build detail view payload for a supplier and its linked default products.
     *
     * @return array{
     *     fornecedor: array<string, mixed>,
     *     produtos: list<array<string, mixed>>,
     *     resumoProdutos: array{total: int, ativos: int, arquivados: int}
     * }
     */
    public function buildShowData(Fornecedor $fornecedor): array
    {
        $loaded = $this->fornecedorRepository->loadCounts($fornecedor);
        $produtos = $this->fornecedorRepository->listProdutosVinculados($loaded);

        $ativosCount = 0;
        $arquivadosCount = 0;
        $produtosSerializados = [];

        foreach ($produtos as $produto) {
            if ($produto->trashed()) {
                $arquivadosCount++;
            } elseif ($produto->ativo) {
                $ativosCount++;
            }

            $produtosSerializados[] = $this->serializeLinkedProduto($produto);
        }

        return [
            'fornecedor' => $this->serializeFornecedor($loaded),
            'produtos' => $produtosSerializados,
            'resumoProdutos' => [
                'total' => $produtos->count(),
                'ativos' => $ativosCount,
                'arquivados' => $arquivadosCount,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeFornecedor(Fornecedor $fornecedor): array
    {
        return [
            'id' => $fornecedor->id,
            'nome' => $fornecedor->nome,
            'nome_fantasia' => $fornecedor->nome_fantasia,
            'documento' => $fornecedor->documento,
            'inscricao_estadual' => $fornecedor->inscricao_estadual,
            'email' => $fornecedor->email,
            'telefone' => $fornecedor->telefone,
            'contato_nome' => $fornecedor->contato_nome,
            'cep' => $fornecedor->cep,
            'endereco' => $fornecedor->endereco,
            'cidade' => $fornecedor->cidade,
            'estado' => $fornecedor->estado,
            'observacoes' => $fornecedor->observacoes,
            'ativo' => $fornecedor->ativo,
            'arquivado' => $fornecedor->trashed(),
            'deleted_at' => $fornecedor->deleted_at?->toISOString(),
            'produtos_count' => (int) ($fornecedor->produtos_padrao_count ?? 0),
            'movimentacoes_count' => (int) ($fornecedor->movimentacoes_count ?? 0),
            'created_at' => $fornecedor->created_at?->toISOString(),
            'updated_at' => $fornecedor->updated_at?->toISOString(),
        ];
    }

    /**
     * @param  array{
     *     nome: string,
     *     nome_fantasia: string|null,
     *     documento: string|null,
     *     inscricao_estadual: string|null,
     *     email: string|null,
     *     telefone: string|null,
     *     contato_nome: string|null,
     *     cep: string|null,
     *     endereco: string|null,
     *     cidade: string|null,
     *     estado: string|null,
     *     observacoes: string|null,
     *     ativo: bool
     * }  $data
     * @return array<string, mixed>
     */
    private function buildPersistencePayload(array $data): array
    {
        $email = $this->normalizeOptionalText($data['email']);
        $estado = $this->normalizeOptionalText($data['estado']);

        if ($estado !== null && mb_strlen($estado) === 2) {
            $estado = mb_strtoupper($estado);
        }

        return [
            'nome' => trim($data['nome']),
            'nome_fantasia' => $this->normalizeOptionalText($data['nome_fantasia']),
            'documento' => self::sanitizeDocumento($data['documento']),
            'inscricao_estadual' => $this->normalizeOptionalText($data['inscricao_estadual']),
            'email' => $email !== null ? mb_strtolower($email) : null,
            'telefone' => $this->normalizeOptionalText($data['telefone']),
            'contato_nome' => $this->normalizeOptionalText($data['contato_nome']),
            'cep' => $this->normalizeOptionalText($data['cep']),
            'endereco' => $this->normalizeOptionalText($data['endereco']),
            'cidade' => $this->normalizeOptionalText($data['cidade']),
            'estado' => $estado,
            'observacoes' => $this->normalizeOptionalText($data['observacoes']),
            'ativo' => $data['ativo'],
        ];
    }

    private function normalizeOptionalText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLinkedProduto(Produto $produto): array
    {
        $fisico = $this->normalizeDecimalString($produto->saldos_sum_quantidade);
        $reservado = $this->normalizeDecimalString($produto->saldos_sum_quantidade_reservada);
        $disponivel = bcsub($fisico, $reservado, 4);

        return [
            'id' => $produto->id,
            'nome' => $produto->nome,
            'sku' => $produto->sku,
            'tipo' => $produto->tipo->value,
            'tipo_label' => $produto->tipo->label(),
            'categoria_nome' => $produto->categoria?->nome,
            'unidade_sigla' => $produto->unidadeMedida->sigla,
            'casas_decimais' => $produto->unidadeMedida->casas_decimais,
            'preco_custo' => $produto->preco_custo,
            'preco_venda' => $produto->preco_venda,
            'quantidade_fisica' => $fisico,
            'quantidade_disponivel' => $disponivel,
            'ativo' => $produto->ativo,
            'arquivado' => $produto->trashed(),
        ];
    }

    /**
     * @param  numeric-string|int|float|null  $raw
     * @return numeric-string
     */
    private function normalizeDecimalString(string|int|float|null $raw): string
    {
        if ($raw === null || ! is_numeric((string) $raw)) {
            return '0.0000';
        }

        /** @var numeric-string $numeric */
        $numeric = (string) $raw;

        return bcadd($numeric, '0', 4);
    }
}
