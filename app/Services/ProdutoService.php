<?php

namespace App\Services;

use App\Enums\TipoProduto;
use App\Models\MovimentacaoEstoque;
use App\Models\Produto;
use App\Models\SaldoEstoque;
use App\Models\UnidadeMedida;
use App\Repositories\FornecedorRepository;
use App\Repositories\ProdutoRepository;
use App\Repositories\UnidadeMedidaRepository;
use DomainException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProdutoService
{
    public function __construct(
        private readonly ProdutoRepository $produtoRepository,
        private readonly UnidadeMedidaRepository $unidadeMedidaRepository,
        private readonly FornecedorRepository $fornecedorRepository,
        private readonly CategoriaService $categoriaService,
    ) {}

    public static function normalizeSku(string $sku): string
    {
        $upper = mb_strtoupper(trim($sku));
        $collapsed = preg_replace('/\s+/', '-', $upper);

        return is_string($collapsed) ? $collapsed : $upper;
    }

    public static function normalizeCodigoBarras(?string $codigoBarras): ?string
    {
        if ($codigoBarras === null) {
            return null;
        }

        $collapsed = preg_replace('/\s+/', '', trim($codigoBarras)) ?? '';

        return $collapsed === '' ? null : $collapsed;
    }

    /**
     * Build paginated catalog payload resolving descendant categories and category paths without N+1.
     *
     * @param  array{
     *     busca: string,
     *     categoria_id: int|null,
     *     tipo: string,
     *     fornecedor_padrao_id: int|null,
     *     controla_estoque: string,
     *     exige_numero_serie: string,
     *     status: string
     * }  $filters
     * @return array{
     *     produtos: LengthAwarePaginator<int, array<string, mixed>>,
     *     opcoesFiltro: array{
     *         tipos: list<array{value: string, label: string, badge_tone: string}>,
     *         categorias: list<array{id: int, nome: string, caminho_completo: string, ativo: bool}>,
     *         fornecedores: list<array{id: int, nome: string, nome_fantasia: string|null, ativo: bool}>
     *     }
     * }
     */
    public function buildCatalogListing(array $filters, int $perPage = 12): array
    {
        $treeMeta = $this->categoriaService->buildTreeView();
        $opcoesPai = $treeMeta['opcoesPai'];

        /** @var array<int, string> $caminhoPorCategoria */
        $caminhoPorCategoria = [];
        /** @var list<int> $categoriaIds */
        $categoriaIds = [];

        foreach ($opcoesPai as $opcao) {
            $caminhoPorCategoria[$opcao['id']] = $opcao['caminho_completo'];

            if ($filters['categoria_id'] !== null && $opcao['id'] === $filters['categoria_id']) {
                $categoriaIds = [$opcao['id'], ...$opcao['descendentes_ids']];
            }
        }

        if ($filters['categoria_id'] !== null && $categoriaIds === []) {
            $categoriaIds = [$filters['categoria_id']];
        }

        $paginator = $this->produtoRepository->paginate([
            'busca' => $filters['busca'],
            'categoria_ids' => $categoriaIds,
            'tipo' => $filters['tipo'],
            'fornecedor_padrao_id' => $filters['fornecedor_padrao_id'],
            'controla_estoque' => $filters['controla_estoque'],
            'exige_numero_serie' => $filters['exige_numero_serie'],
            'status' => $filters['status'],
        ], $perPage);

        $fornecedores = array_values($this->fornecedorRepository
            ->listActiveForSelect($filters['fornecedor_padrao_id'])
            ->map(static fn ($fornecedor): array => [
                'id' => $fornecedor->id,
                'nome' => $fornecedor->nome,
                'nome_fantasia' => $fornecedor->nome_fantasia,
                'ativo' => $fornecedor->ativo,
            ])
            ->all());

        $categorias = array_map(
            static fn (array $cat): array => [
                'id' => $cat['id'],
                'nome' => $cat['nome'],
                'caminho_completo' => $cat['caminho_completo'],
                'ativo' => $cat['ativo'],
            ],
            $opcoesPai,
        );

        return [
            'produtos' => $paginator->through(
                fn (Produto $produto): array => $this->serializeCatalogRow($produto, $caminhoPorCategoria),
            ),
            'opcoesFiltro' => [
                'tipos' => TipoProduto::options(),
                'categorias' => $categorias,
                'fornecedores' => $fornecedores,
            ],
        ];
    }

    /**
     * Build select options for product creation and edition forms.
     *
     * @return array{
     *     tiposDisponiveis: list<array{value: string, label: string, badge_tone: string}>,
     *     unidadesMedida: list<array{id: int, nome: string, sigla: string, permite_fracionamento: bool, casas_decimais: int, ativo: bool}>,
     *     categorias: list<array{id: int, nome: string, caminho_completo: string, ativo: bool}>,
     *     fornecedores: list<array{id: int, nome: string, nome_fantasia: string|null, documento: string|null, ativo: bool}>
     * }
     */
    public function buildFormOptions(?Produto $editing = null): array
    {
        $treeMeta = $this->categoriaService->buildTreeView();

        $unidades = array_values($this->unidadeMedidaRepository
            ->listActiveForSelect($editing?->unidade_medida_id)
            ->map(static fn (UnidadeMedida $u): array => [
                'id' => $u->id,
                'nome' => $u->nome,
                'sigla' => $u->sigla,
                'permite_fracionamento' => $u->permite_fracionamento,
                'casas_decimais' => $u->casas_decimais,
                'ativo' => $u->ativo,
            ])
            ->all());

        $fornecedores = array_values($this->fornecedorRepository
            ->listActiveForSelect($editing?->fornecedor_padrao_id)
            ->map(static fn ($f): array => [
                'id' => $f->id,
                'nome' => $f->nome,
                'nome_fantasia' => $f->nome_fantasia,
                'documento' => $f->documento,
                'ativo' => $f->ativo,
            ])
            ->all());

        $categorias = array_map(
            static fn (array $cat): array => [
                'id' => $cat['id'],
                'nome' => $cat['nome'],
                'caminho_completo' => $cat['caminho_completo'],
                'ativo' => $cat['ativo'],
            ],
            $treeMeta['opcoesPai'],
        );

        return [
            'tiposDisponiveis' => TipoProduto::options(),
            'unidadesMedida' => $unidades,
            'categorias' => $categorias,
            'fornecedores' => $fornecedores,
        ];
    }

    /**
     * Serialize an existing product for the edit form.
     *
     * @return array<string, mixed>
     */
    public function serializeForForm(Produto $produto): array
    {
        return [
            'id' => $produto->id,
            'nome' => $produto->nome,
            'slug' => $produto->slug,
            'sku' => $produto->sku,
            'codigo_barras' => $produto->codigo_barras,
            'tipo' => $produto->tipo->value,
            'categoria_id' => $produto->categoria_id,
            'unidade_medida_id' => $produto->unidade_medida_id,
            'fornecedor_padrao_id' => $produto->fornecedor_padrao_id,
            'marca' => $produto->marca,
            'modelo' => $produto->modelo,
            'descricao' => $produto->descricao,
            'preco_custo' => $produto->preco_custo,
            'preco_venda' => $produto->preco_venda,
            'estoque_minimo' => $produto->estoque_minimo,
            'estoque_maximo' => $produto->estoque_maximo,
            'controla_estoque' => $produto->controla_estoque,
            'exige_numero_serie' => $produto->exige_numero_serie,
            'atributos' => $this->serializeAtributosPairs($produto->atributos),
            'ativo' => $produto->ativo,
        ];
    }

    /**
     * Build complete 360º product profile payload (RN-001, RN-006, RN-008).
     *
     * @return array{
     *     produto: array<string, mixed>,
     *     consolidadoSaldos: array<string, mixed>,
     *     saldosPorLocal: list<array<string, mixed>>,
     *     movimentacoesRecentes: list<array<string, mixed>>
     * }
     */
    public function buildFicha360(Produto $produto): array
    {
        $loaded = $this->produtoRepository->loadFicha360Relations($produto);
        $treeMeta = $this->categoriaService->buildTreeView();

        $caminhoCategoria = $loaded->categoria?->nome;
        if ($loaded->categoria_id !== null) {
            foreach ($treeMeta['opcoesPai'] as $opcao) {
                if ($opcao['id'] === $loaded->categoria_id) {
                    $caminhoCategoria = $opcao['caminho_completo'];
                    break;
                }
            }
        }

        $fisicoTotal = '0.0000';
        $reservadoTotal = '0.0000';
        $valorPatrimonial = '0.0000';
        $saldosPorLocal = [];

        foreach ($loaded->saldos as $saldo) {
            $fisico = $this->toDecimal4($saldo->quantidade);
            $reservado = $this->toDecimal4($saldo->quantidade_reservada);
            $disponivel = bcsub($fisico, $reservado, 4);
            $custoMedio = $this->toDecimal4($saldo->custo_medio);
            $valorPosicao = bcmul($fisico, $custoMedio, 4);

            $fisicoTotal = bcadd($fisicoTotal, $fisico, 4);
            $reservadoTotal = bcadd($reservadoTotal, $reservado, 4);
            $valorPatrimonial = bcadd($valorPatrimonial, $valorPosicao, 4);

            $saldosPorLocal[] = $this->serializeSaldoLocal($saldo, $loaded->estoque_minimo);
        }

        $disponivelTotal = bcsub($fisicoTotal, $reservadoTotal, 4);
        $estoqueMinimoGlobal = $this->toDecimal4($loaded->estoque_minimo);
        $abaixoMinimoGlobal = $loaded->controla_estoque
            && bccomp($estoqueMinimoGlobal, '0.0000', 4) > 0
            && bccomp($disponivelTotal, $estoqueMinimoGlobal, 4) <= 0;

        $movimentacoes = array_values($this->produtoRepository
            ->listRecentMovimentacoes($loaded, 10)
            ->map(fn (MovimentacaoEstoque $mov): array => $this->serializeMovimentacao($mov))
            ->all());

        $precificacao = $this->computeMarginMetrics($loaded->preco_custo, $loaded->preco_venda);

        return [
            'produto' => [
                'id' => $loaded->id,
                'nome' => $loaded->nome,
                'slug' => $loaded->slug,
                'sku' => $loaded->sku,
                'codigo_barras' => $loaded->codigo_barras,
                'tipo' => $loaded->tipo->value,
                'tipo_label' => $loaded->tipo->label(),
                'tipo_tone' => $loaded->tipo->badgeTone(),
                'marca' => $loaded->marca,
                'modelo' => $loaded->modelo,
                'descricao' => $loaded->descricao,
                'categoria' => $loaded->categoria !== null ? [
                    'id' => $loaded->categoria->id,
                    'nome' => $loaded->categoria->nome,
                    'caminho_completo' => $caminhoCategoria ?? $loaded->categoria->nome,
                ] : null,
                'unidade_medida' => [
                    'id' => $loaded->unidadeMedida->id,
                    'nome' => $loaded->unidadeMedida->nome,
                    'sigla' => $loaded->unidadeMedida->sigla,
                    'permite_fracionamento' => $loaded->unidadeMedida->permite_fracionamento,
                    'casas_decimais' => $loaded->unidadeMedida->casas_decimais,
                ],
                'fornecedor_padrao' => $loaded->fornecedorPadrao !== null ? [
                    'id' => $loaded->fornecedorPadrao->id,
                    'nome' => $loaded->fornecedorPadrao->nome,
                    'nome_fantasia' => $loaded->fornecedorPadrao->nome_fantasia,
                    'documento' => $loaded->fornecedorPadrao->documento,
                    'arquivado' => $loaded->fornecedorPadrao->trashed(),
                ] : null,
                'preco_custo' => $loaded->preco_custo,
                'preco_venda' => $loaded->preco_venda,
                'lucro_unitario' => $precificacao['lucro_unitario'],
                'margem_venda_percentual' => $precificacao['margem_venda_percentual'],
                'markup_custo_percentual' => $precificacao['markup_custo_percentual'],
                'estoque_minimo' => $loaded->estoque_minimo,
                'estoque_maximo' => $loaded->estoque_maximo,
                'controla_estoque' => $loaded->controla_estoque,
                'exige_numero_serie' => $loaded->exige_numero_serie,
                'atributos' => $this->serializeAtributosPairs($loaded->atributos),
                'ativo' => $loaded->ativo,
                'arquivado' => $loaded->trashed(),
                'deleted_at' => $loaded->deleted_at?->toISOString(),
                'movimentacoes_count' => (int) ($loaded->movimentacoes_count ?? 0),
                'created_at' => $loaded->created_at?->toISOString(),
                'updated_at' => $loaded->updated_at?->toISOString(),
            ],
            'consolidadoSaldos' => [
                'quantidade_fisica' => $fisicoTotal,
                'quantidade_reservada' => $reservadoTotal,
                'quantidade_disponivel' => $disponivelTotal,
                'valor_patrimonial' => $valorPatrimonial,
                'locais_count' => count($saldosPorLocal),
                'abaixo_minimo_global' => $abaixoMinimoGlobal,
            ],
            'saldosPorLocal' => $saldosPorLocal,
            'movimentacoesRecentes' => $movimentacoes,
        ];
    }

    /**
     * @param  array{
     *     nome: string,
     *     slug: string|null,
     *     sku: string,
     *     codigo_barras: string|null,
     *     tipo: TipoProduto,
     *     categoria_id: int|null,
     *     unidade_medida_id: int,
     *     fornecedor_padrao_id: int|null,
     *     marca: string|null,
     *     modelo: string|null,
     *     descricao: string|null,
     *     preco_custo: string,
     *     preco_venda: string|null,
     *     estoque_minimo: string,
     *     estoque_maximo: string|null,
     *     controla_estoque: bool,
     *     exige_numero_serie: bool,
     *     atributos: array<string, mixed>|null,
     *     ativo: bool
     * }  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): Produto
    {
        $payload = $this->validateAndPreparePayload($data, null);

        return $this->produtoRepository->create($payload);
    }

    /**
     * @param  array{
     *     nome: string,
     *     slug: string|null,
     *     sku: string,
     *     codigo_barras: string|null,
     *     tipo: TipoProduto,
     *     categoria_id: int|null,
     *     unidade_medida_id: int,
     *     fornecedor_padrao_id: int|null,
     *     marca: string|null,
     *     modelo: string|null,
     *     descricao: string|null,
     *     preco_custo: string,
     *     preco_venda: string|null,
     *     estoque_minimo: string,
     *     estoque_maximo: string|null,
     *     controla_estoque: bool,
     *     exige_numero_serie: bool,
     *     atributos: array<string, mixed>|null,
     *     ativo: bool
     * }  $data
     *
     * @throws ValidationException
     */
    public function update(Produto $produto, array $data): Produto
    {
        $payload = $this->validateAndPreparePayload($data, $produto);

        return $this->produtoRepository->update($produto, $payload);
    }

    /**
     * Soft-delete a product safely, blocking archival while positive physical stock or active reservations exist.
     *
     * @throws DomainException
     */
    public function archive(Produto $produto): void
    {
        if ($produto->trashed()) {
            throw new DomainException('Este produto já se encontra arquivado.');
        }

        if ($this->produtoRepository->hasSaldoPositivoOuReservaAtiva($produto)) {
            throw new DomainException(
                'Não é possível arquivar este produto pois ainda existem saldos físicos positivos ou reservas ativas em estoque. Zere ou transfira as posições antes de arquivá-lo.',
            );
        }

        $this->produtoRepository->softDelete($produto);
    }

    /**
     * Restore a previously archived product.
     *
     * @throws DomainException
     */
    public function restore(Produto $produto): Produto
    {
        if (! $produto->trashed()) {
            throw new DomainException('Apenas produtos arquivados podem ser restaurados.');
        }

        return $this->produtoRepository->restore($produto);
    }

    /**
     * @param  array{
     *     nome: string,
     *     slug: string|null,
     *     sku: string,
     *     codigo_barras: string|null,
     *     tipo: TipoProduto,
     *     categoria_id: int|null,
     *     unidade_medida_id: int,
     *     fornecedor_padrao_id: int|null,
     *     marca: string|null,
     *     modelo: string|null,
     *     descricao: string|null,
     *     preco_custo: string,
     *     preco_venda: string|null,
     *     estoque_minimo: string,
     *     estoque_maximo: string|null,
     *     controla_estoque: bool,
     *     exige_numero_serie: bool,
     *     atributos: array<string, mixed>|null,
     *     ativo: bool
     * }  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validateAndPreparePayload(array $data, ?Produto $current): array
    {
        $unidade = $this->unidadeMedidaRepository->findById($data['unidade_medida_id']);

        if ($unidade === null) {
            throw ValidationException::withMessages([
                'unidade_medida_id' => 'A unidade de medida selecionada não existe.',
            ]);
        }

        if ($data['exige_numero_serie']) {
            if (! $data['controla_estoque']) {
                throw ValidationException::withMessages([
                    'controla_estoque' => 'Produtos controlados por número de série exigem que o controle de estoque esteja ativo.',
                ]);
            }

            if ($unidade->permite_fracionamento) {
                throw ValidationException::withMessages([
                    'exige_numero_serie' => 'Produtos controlados por número de série exigem uma unidade de medida inteira (sem fracionamento).',
                ]);
            }
        }

        $this->assertRespectsUnitPrecision('estoque_minimo', $data['estoque_minimo'], $unidade);

        if ($data['estoque_maximo'] !== null) {
            $this->assertRespectsUnitPrecision('estoque_maximo', $data['estoque_maximo'], $unidade);
        }

        $estoqueMinimo = $this->toDecimal4($data['estoque_minimo']);
        $estoqueMaximo = $data['estoque_maximo'] !== null ? $this->toDecimal4($data['estoque_maximo']) : null;

        if ($estoqueMaximo !== null && bccomp($estoqueMaximo, $estoqueMinimo, 4) < 0) {
            throw ValidationException::withMessages([
                'estoque_maximo' => 'O estoque máximo deve ser maior ou igual ao estoque mínimo.',
            ]);
        }

        $slug = $this->resolveUniqueSlug($data['slug'], $data['nome'], $current?->id);

        return [
            'categoria_id' => $data['categoria_id'],
            'unidade_medida_id' => $unidade->id,
            'fornecedor_padrao_id' => $data['fornecedor_padrao_id'],
            'nome' => trim($data['nome']),
            'slug' => $slug,
            'sku' => self::normalizeSku($data['sku']),
            'codigo_barras' => self::normalizeCodigoBarras($data['codigo_barras']),
            'tipo' => $data['tipo'],
            'marca' => $this->normalizeOptionalText($data['marca']),
            'modelo' => $this->normalizeOptionalText($data['modelo']),
            'descricao' => $this->normalizeOptionalText($data['descricao']),
            'preco_custo' => $this->toDecimal4($data['preco_custo']),
            'preco_venda' => $this->toDecimal2($data['preco_venda']),
            'estoque_minimo' => $estoqueMinimo,
            'estoque_maximo' => $estoqueMaximo,
            'controla_estoque' => $data['controla_estoque'],
            'exige_numero_serie' => $data['exige_numero_serie'],
            'atributos' => $this->normalizeAtributos($data['atributos']),
            'ativo' => $data['ativo'],
        ];
    }

    /**
     * @throws ValidationException
     */
    private function assertRespectsUnitPrecision(string $field, string $numericValue, UnidadeMedida $unidade): void
    {
        $parts = explode('.', ltrim(trim($numericValue), '+-'));
        $decimals = str_pad($parts[1] ?? '', 4, '0');
        $extraDigits = substr($decimals, $unidade->casas_decimais);

        if ($extraDigits !== '' && trim($extraDigits, '0') !== '') {
            $message = $unidade->casas_decimais === 0
                ? sprintf(
                    'A unidade de medida %s (%s) não permite quantidades fracionadas.',
                    $unidade->nome,
                    $unidade->sigla,
                )
                : sprintf(
                    'A unidade de medida %s permite no máximo %d casa(s) decimal(is).',
                    $unidade->sigla,
                    $unidade->casas_decimais,
                );

            throw ValidationException::withMessages([
                $field => $message,
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function resolveUniqueSlug(?string $manualSlug, string $nome, ?int $ignoreId = null): string
    {
        if ($manualSlug !== null && trim($manualSlug) !== '') {
            $normalized = Str::slug(trim($manualSlug));

            if ($normalized === '') {
                throw ValidationException::withMessages([
                    'slug' => 'Informe um slug válido contendo letras ou números.',
                ]);
            }

            $normalized = mb_substr($normalized, 0, 200);

            if ($this->produtoRepository->slugExists($normalized, $ignoreId)) {
                throw ValidationException::withMessages([
                    'slug' => 'Já existe um produto cadastrado com este slug.',
                ]);
            }

            return $normalized;
        }

        $base = Str::slug(trim($nome));
        if ($base === '') {
            $base = 'produto';
        }

        $base = mb_substr($base, 0, 185);
        $candidate = $base;
        $suffix = 2;

        while ($this->produtoRepository->slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * @param  array<string, mixed>|null  $rawAtributos
     * @return array<string, string|int|float|bool>|null
     */
    private function normalizeAtributos(?array $rawAtributos): ?array
    {
        if ($rawAtributos === null || $rawAtributos === []) {
            return null;
        }

        /** @var array<string, string|int|float|bool> $normalized */
        $normalized = [];

        foreach ($rawAtributos as $key => $value) {
            $cleanKey = trim((string) $key);
            if ($cleanKey === '') {
                continue;
            }

            if (is_string($value)) {
                $cleanValue = trim($value);
                if ($cleanValue === '') {
                    continue;
                }
                $normalized[$cleanKey] = $cleanValue;
            } elseif (is_int($value) || is_float($value) || is_bool($value)) {
                $normalized[$cleanKey] = $value;
            }
        }

        return $normalized === [] ? null : $normalized;
    }

    /**
     * @param  array<string, mixed>|null  $atributos
     * @return list<array{chave: string, valor: string}>
     */
    private function serializeAtributosPairs(?array $atributos): array
    {
        if ($atributos === null || $atributos === []) {
            return [];
        }

        $pairs = [];
        foreach ($atributos as $chave => $valor) {
            if (is_bool($valor)) {
                $stringVal = $valor ? 'Sim' : 'Não';
            } elseif (is_scalar($valor)) {
                $stringVal = (string) $valor;
            } else {
                $encoded = json_encode($valor, JSON_UNESCAPED_UNICODE);
                $stringVal = is_string($encoded) ? $encoded : '';
            }

            $pairs[] = [
                'chave' => (string) $chave,
                'valor' => $stringVal,
            ];
        }

        return $pairs;
    }

    /**
     * @param  array<int, string>  $caminhoPorCategoria
     * @return array<string, mixed>
     */
    private function serializeCatalogRow(Produto $produto, array $caminhoPorCategoria): array
    {
        $fisico = $this->normalizeAggregate($produto->saldos_sum_quantidade);
        $reservado = $this->normalizeAggregate($produto->saldos_sum_quantidade_reservada);
        $disponivel = bcsub($fisico, $reservado, 4);
        $minimo = $this->toDecimal4($produto->estoque_minimo);

        $abaixoMinimo = $produto->controla_estoque
            && bccomp($minimo, '0.0000', 4) > 0
            && bccomp($disponivel, $minimo, 4) <= 0;

        return [
            'id' => $produto->id,
            'nome' => $produto->nome,
            'slug' => $produto->slug,
            'sku' => $produto->sku,
            'codigo_barras' => $produto->codigo_barras,
            'tipo' => $produto->tipo->value,
            'tipo_label' => $produto->tipo->label(),
            'tipo_tone' => $produto->tipo->badgeTone(),
            'marca' => $produto->marca,
            'modelo' => $produto->modelo,
            'categoria_id' => $produto->categoria_id,
            'categoria_nome' => $produto->categoria?->nome,
            'categoria_caminho' => $produto->categoria_id !== null
                ? ($caminhoPorCategoria[$produto->categoria_id] ?? $produto->categoria?->nome)
                : null,
            'unidade_sigla' => $produto->unidadeMedida->sigla,
            'casas_decimais' => $produto->unidadeMedida->casas_decimais,
            'fornecedor_padrao_id' => $produto->fornecedor_padrao_id,
            'fornecedor_nome' => $produto->fornecedorPadrao !== null
                ? ($produto->fornecedorPadrao->nome_fantasia ?? $produto->fornecedorPadrao->nome)
                : null,
            'preco_custo' => $produto->preco_custo,
            'preco_venda' => $produto->preco_venda,
            'estoque_minimo' => $produto->estoque_minimo,
            'estoque_maximo' => $produto->estoque_maximo,
            'quantidade_fisica' => $fisico,
            'quantidade_reservada' => $reservado,
            'quantidade_disponivel' => $disponivel,
            'abaixo_minimo' => $abaixoMinimo,
            'controla_estoque' => $produto->controla_estoque,
            'exige_numero_serie' => $produto->exige_numero_serie,
            'atributos_count' => is_array($produto->atributos) ? count($produto->atributos) : 0,
            'ativo' => $produto->ativo,
            'arquivado' => $produto->trashed(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSaldoLocal(SaldoEstoque $saldo, string $estoqueMinimoGlobal): array
    {
        $fisico = $this->toDecimal4($saldo->quantidade);
        $reservado = $this->toDecimal4($saldo->quantidade_reservada);
        $disponivel = bcsub($fisico, $reservado, 4);
        $minimoEfetivo = $saldo->estoque_minimo !== null
            ? $this->toDecimal4($saldo->estoque_minimo)
            : $this->toDecimal4($estoqueMinimoGlobal);

        return [
            'id' => $saldo->id,
            'local_id' => $saldo->localEstoque->id,
            'local_nome' => $saldo->localEstoque->nome,
            'local_codigo' => $saldo->localEstoque->codigo,
            'local_tipo_label' => $saldo->localEstoque->tipo->label(),
            'local_tipo_tone' => $saldo->localEstoque->tipo->badgeTone(),
            'local_padrao' => $saldo->localEstoque->padrao,
            'local_ativo' => $saldo->localEstoque->ativo,
            'localizacao_interna' => $saldo->localizacao_interna,
            'quantidade' => $fisico,
            'quantidade_reservada' => $reservado,
            'quantidade_disponivel' => $disponivel,
            'custo_medio' => $this->toDecimal4($saldo->custo_medio),
            'estoque_minimo_local' => $saldo->estoque_minimo,
            'estoque_minimo_efetivo' => $minimoEfetivo,
            'abaixo_minimo' => bccomp($minimoEfetivo, '0.0000', 4) > 0
                && bccomp($disponivel, $minimoEfetivo, 4) <= 0,
            'ultima_movimentacao_em' => $saldo->ultima_movimentacao_em?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMovimentacao(MovimentacaoEstoque $mov): array
    {
        return [
            'id' => $mov->id,
            'codigo_operacao' => $mov->codigo_operacao,
            'tipo' => $mov->tipo->value,
            'tipo_label' => $mov->tipo->label(),
            'quantidade' => $mov->quantidade,
            'saldo_resultante' => $mov->saldo_resultante,
            'custo_unitario' => $mov->custo_unitario,
            'documento_referencia' => $mov->documento_referencia,
            'motivo' => $mov->motivo,
            'local_nome' => $mov->localEstoque->nome,
            'local_codigo' => $mov->localEstoque->codigo,
            'usuario_nome' => $mov->usuario?->name,
            'fornecedor_nome' => $mov->fornecedor !== null
                ? ($mov->fornecedor->nome_fantasia ?? $mov->fornecedor->nome)
                : null,
            'ocorrido_em' => $mov->ocorrido_em->toISOString(),
        ];
    }

    /**
     * @return array{
     *     lucro_unitario: numeric-string|null,
     *     margem_venda_percentual: float|null,
     *     markup_custo_percentual: float|null
     * }
     */
    private function computeMarginMetrics(string $precoCusto, ?string $precoVenda): array
    {
        if ($precoVenda === null) {
            return [
                'lucro_unitario' => null,
                'margem_venda_percentual' => null,
                'markup_custo_percentual' => null,
            ];
        }

        $custo = $this->toDecimal4($precoCusto);
        $venda = $this->toDecimal4($precoVenda);
        $lucro = bcsub($venda, $custo, 4);

        $custoFloat = (float) $custo;
        $vendaFloat = (float) $venda;
        $lucroFloat = (float) $lucro;

        return [
            'lucro_unitario' => $lucro,
            'margem_venda_percentual' => $vendaFloat > 0.0 ? round(($lucroFloat / $vendaFloat) * 100, 2) : null,
            'markup_custo_percentual' => $custoFloat > 0.0 ? round(($lucroFloat / $custoFloat) * 100, 2) : null,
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
     * @param  numeric-string|int|float|null  $raw
     * @return numeric-string
     */
    private function normalizeAggregate(string|int|float|null $raw): string
    {
        if ($raw === null || ! is_numeric((string) $raw)) {
            return '0.0000';
        }

        /** @var numeric-string $numeric */
        $numeric = (string) $raw;

        return bcadd($numeric, '0', 4);
    }

    /**
     * @return numeric-string
     */
    private function toDecimal4(string $value): string
    {
        $trimmed = trim($value);
        if (! is_numeric($trimmed)) {
            return '0.0000';
        }

        return bcadd($trimmed, '0', 4);
    }

    /**
     * @return numeric-string|null
     */
    private function toDecimal2(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || ! is_numeric($trimmed)) {
            return null;
        }

        return bcadd($trimmed, '0', 2);
    }
}
