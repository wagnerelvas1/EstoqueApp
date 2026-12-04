<?php

namespace App\Http\Controllers;

use App\Enums\TipoProduto;
use App\Http\Requests\RestoreProdutoRequest;
use App\Http\Requests\StoreProdutoRequest;
use App\Http\Requests\UpdateProdutoRequest;
use App\Models\Produto;
use App\Models\User;
use App\Repositories\ProdutoRepository;
use App\Services\ProdutoService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProdutoController extends Controller
{
    public function __construct(
        private readonly ProdutoRepository $produtoRepository,
        private readonly ProdutoService $produtoService,
    ) {}

    /**
     * Display the paginated multi-segment product catalog with combined filters and zero N+1.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Produto::class);

        /** @var User $actor */
        $actor = $request->user();

        $rawCategoriaId = $request->input('categoria_id');
        $rawFornecedorId = $request->input('fornecedor_padrao_id');
        $rawTipo = $request->string('tipo')->trim()->toString();
        $rawStatus = $request->string('status')->trim()->toString();

        $categoriaId = is_numeric($rawCategoriaId) && (int) $rawCategoriaId > 0
            ? (int) $rawCategoriaId
            : null;
        $fornecedorId = is_numeric($rawFornecedorId) && (int) $rawFornecedorId > 0
            ? (int) $rawFornecedorId
            : null;
        $tipoEnum = TipoProduto::tryFrom($rawTipo);
        $tipo = $tipoEnum !== null ? $tipoEnum->value : '';
        $status = in_array($rawStatus, ['ativos', 'inativos', 'arquivados'], true) ? $rawStatus : '';
        $controlaEstoque = $request->string('controla_estoque')->trim()->toString();
        $exigeSerie = $request->string('exige_numero_serie')->trim()->toString();

        $filters = [
            'busca' => $request->string('busca')->trim()->toString(),
            'categoria_id' => $categoriaId,
            'tipo' => $tipo,
            'fornecedor_padrao_id' => $fornecedorId,
            'controla_estoque' => in_array($controlaEstoque, ['1', '0'], true) ? $controlaEstoque : '',
            'exige_numero_serie' => in_array($exigeSerie, ['1', '0'], true) ? $exigeSerie : '',
            'status' => $status,
        ];

        $listing = $this->produtoService->buildCatalogListing($filters, 12);

        return Inertia::render('produtos/index', [
            'produtos' => $listing['produtos'],
            'filtros' => [
                'busca' => $filters['busca'],
                'categoria_id' => $categoriaId !== null ? (string) $categoriaId : '',
                'tipo' => $filters['tipo'],
                'fornecedor_padrao_id' => $fornecedorId !== null ? (string) $fornecedorId : '',
                'controla_estoque' => $filters['controla_estoque'],
                'exige_numero_serie' => $filters['exige_numero_serie'],
                'status' => $filters['status'],
            ],
            'opcoesFiltro' => $listing['opcoesFiltro'],
            'resumo' => $this->produtoRepository->summaryCounts(),
            'canManage' => $actor->can('create', Produto::class),
        ]);
    }

    /**
     * Render the product creation form.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Produto::class);

        $rawFornecedorId = $request->input('fornecedor_padrao_id');
        $preselectedFornecedorId = is_numeric($rawFornecedorId) && (int) $rawFornecedorId > 0
            ? (int) $rawFornecedorId
            : null;

        return Inertia::render('produtos/form', [
            'mode' => 'create',
            'produto' => null,
            'preselectedFornecedorId' => $preselectedFornecedorId,
            ...$this->produtoService->buildFormOptions(),
        ]);
    }

    /**
     * Persist a newly created product in the catalog.
     */
    public function store(StoreProdutoRequest $request): RedirectResponse
    {
        $produto = $this->produtoService->create($this->extractValidatedData($request, true));

        return redirect()
            ->route('produtos.show', $produto)
            ->with('success', 'Produto cadastrado com sucesso.');
    }

    /**
     * Render the 360º product profile page.
     */
    public function show(Request $request, Produto $produto): Response
    {
        Gate::authorize('view', $produto);

        /** @var User $actor */
        $actor = $request->user();

        return Inertia::render('produtos/show', [
            ...$this->produtoService->buildFicha360($produto),
            'canManage' => $actor->can('update', $produto),
        ]);
    }

    /**
     * Render the product edition form.
     */
    public function edit(Produto $produto): Response
    {
        Gate::authorize('update', $produto);

        return Inertia::render('produtos/form', [
            'mode' => 'edit',
            'produto' => $this->produtoService->serializeForForm($produto),
            'preselectedFornecedorId' => null,
            ...$this->produtoService->buildFormOptions($produto),
        ]);
    }

    /**
     * Update an existing product in the catalog.
     */
    public function update(UpdateProdutoRequest $request, Produto $produto): RedirectResponse
    {
        $atualizado = $this->produtoService->update(
            $produto,
            $this->extractValidatedData($request, $produto->ativo),
        );

        return redirect()
            ->route('produtos.show', $atualizado)
            ->with('success', 'Produto atualizado com sucesso.');
    }

    /**
     * Soft-delete (archive) a product when no positive stock or active reservations exist (RN-007).
     */
    public function destroy(Produto $produto): RedirectResponse
    {
        Gate::authorize('delete', $produto);

        try {
            $this->produtoService->archive($produto);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Produto arquivado com sucesso.');
    }

    /**
     * Restore a previously archived product.
     */
    public function restore(RestoreProdutoRequest $request, Produto $produto): RedirectResponse
    {
        try {
            $this->produtoService->restore($produto);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Produto restaurado com sucesso.');
    }

    /**
     * @return array{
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
     * }
     */
    private function extractValidatedData(Request $request, bool $defaultAtivo): array
    {
        $rawCategoriaId = $request->input('categoria_id');
        $rawFornecedorId = $request->input('fornecedor_padrao_id');
        $rawPrecoVenda = $request->input('preco_venda');
        $rawEstoqueMaximo = $request->input('estoque_maximo');
        $rawAtributos = $request->input('atributos');

        /** @var array<string, mixed>|null $atributos */
        $atributos = is_array($rawAtributos) ? $rawAtributos : null;

        return [
            'nome' => $request->string('nome')->toString(),
            'slug' => $this->nullableString($request, 'slug'),
            'sku' => $request->string('sku')->toString(),
            'codigo_barras' => $this->nullableString($request, 'codigo_barras'),
            'tipo' => TipoProduto::from($request->string('tipo')->toString()),
            'categoria_id' => is_numeric($rawCategoriaId) ? (int) $rawCategoriaId : null,
            'unidade_medida_id' => $request->integer('unidade_medida_id'),
            'fornecedor_padrao_id' => is_numeric($rawFornecedorId) ? (int) $rawFornecedorId : null,
            'marca' => $this->nullableString($request, 'marca'),
            'modelo' => $this->nullableString($request, 'modelo'),
            'descricao' => $this->nullableString($request, 'descricao'),
            'preco_custo' => (string) $request->input('preco_custo', '0'),
            'preco_venda' => $rawPrecoVenda !== null && $rawPrecoVenda !== '' ? (string) $rawPrecoVenda : null,
            'estoque_minimo' => (string) $request->input('estoque_minimo', '0'),
            'estoque_maximo' => $rawEstoqueMaximo !== null && $rawEstoqueMaximo !== '' ? (string) $rawEstoqueMaximo : null,
            'controla_estoque' => $request->boolean('controla_estoque'),
            'exige_numero_serie' => $request->boolean('exige_numero_serie'),
            'atributos' => $atributos,
            'ativo' => $request->boolean('ativo', $defaultAtivo),
        ];
    }

    private function nullableString(Request $request, string $key): ?string
    {
        $value = $request->input($key);

        return is_string($value) ? $value : null;
    }
}
