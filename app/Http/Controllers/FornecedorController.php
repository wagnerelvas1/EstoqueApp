<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestoreFornecedorRequest;
use App\Http\Requests\StoreFornecedorRequest;
use App\Http\Requests\UpdateFornecedorRequest;
use App\Models\Fornecedor;
use App\Models\User;
use App\Repositories\FornecedorRepository;
use App\Services\FornecedorService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FornecedorController extends Controller
{
    public function __construct(
        private readonly FornecedorRepository $fornecedorRepository,
        private readonly FornecedorService $fornecedorService,
    ) {}

    /**
     * Display the paginated supplier directory with search and status filters.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Fornecedor::class);

        /** @var User $actor */
        $actor = $request->user();

        $busca = $request->string('busca')->trim()->toString();
        $rawStatus = $request->string('status')->trim()->toString();
        $status = in_array($rawStatus, ['ativos', 'inativos', 'arquivados'], true) ? $rawStatus : '';
        $buscaDocumento = FornecedorService::sanitizeDocumento($busca) ?? '';

        $paginator = $this->fornecedorRepository->paginate([
            'busca' => $busca,
            'busca_documento' => $buscaDocumento !== mb_strtoupper($busca) ? $buscaDocumento : '',
            'status' => $status,
        ], 10);

        return Inertia::render('fornecedores/index', [
            'fornecedores' => $paginator->through(
                fn (Fornecedor $fornecedor): array => $this->fornecedorService->serializeFornecedor($fornecedor),
            ),
            'filtros' => [
                'busca' => $busca,
                'status' => $status,
            ],
            'resumo' => $this->fornecedorRepository->summaryCounts(),
            'canManage' => $actor->can('create', Fornecedor::class),
        ]);
    }

    /**
     * Display full details of a supplier and products where it acts as default supplier.
     */
    public function show(Request $request, Fornecedor $fornecedor): Response
    {
        Gate::authorize('view', $fornecedor);

        /** @var User $actor */
        $actor = $request->user();

        $dados = $this->fornecedorService->buildShowData($fornecedor);

        return Inertia::render('fornecedores/show', [
            'fornecedor' => $dados['fornecedor'],
            'produtos' => $dados['produtos'],
            'resumoProdutos' => $dados['resumoProdutos'],
            'canManage' => $actor->can('update', $fornecedor),
        ]);
    }

    /**
     * Store a newly created supplier.
     */
    public function store(StoreFornecedorRequest $request): RedirectResponse
    {
        $this->fornecedorService->create([
            'nome' => $request->string('nome')->toString(),
            'nome_fantasia' => $this->nullableInputString($request, 'nome_fantasia'),
            'documento' => $this->nullableInputString($request, 'documento'),
            'inscricao_estadual' => $this->nullableInputString($request, 'inscricao_estadual'),
            'email' => $this->nullableInputString($request, 'email'),
            'telefone' => $this->nullableInputString($request, 'telefone'),
            'contato_nome' => $this->nullableInputString($request, 'contato_nome'),
            'cep' => $this->nullableInputString($request, 'cep'),
            'endereco' => $this->nullableInputString($request, 'endereco'),
            'cidade' => $this->nullableInputString($request, 'cidade'),
            'estado' => $this->nullableInputString($request, 'estado'),
            'observacoes' => $this->nullableInputString($request, 'observacoes'),
            'ativo' => $request->boolean('ativo', true),
        ]);

        return back()->with('success', 'Fornecedor cadastrado com sucesso.');
    }

    /**
     * Update an existing active/inactive supplier.
     */
    public function update(UpdateFornecedorRequest $request, Fornecedor $fornecedor): RedirectResponse
    {
        $this->fornecedorService->update($fornecedor, [
            'nome' => $request->string('nome')->toString(),
            'nome_fantasia' => $this->nullableInputString($request, 'nome_fantasia'),
            'documento' => $this->nullableInputString($request, 'documento'),
            'inscricao_estadual' => $this->nullableInputString($request, 'inscricao_estadual'),
            'email' => $this->nullableInputString($request, 'email'),
            'telefone' => $this->nullableInputString($request, 'telefone'),
            'contato_nome' => $this->nullableInputString($request, 'contato_nome'),
            'cep' => $this->nullableInputString($request, 'cep'),
            'endereco' => $this->nullableInputString($request, 'endereco'),
            'cidade' => $this->nullableInputString($request, 'cidade'),
            'estado' => $this->nullableInputString($request, 'estado'),
            'observacoes' => $this->nullableInputString($request, 'observacoes'),
            'ativo' => $request->boolean('ativo'),
        ]);

        return back()->with('success', 'Fornecedor atualizado com sucesso.');
    }

    /**
     * Soft-delete (archive) a supplier preserving historical links (RN-007).
     */
    public function destroy(Fornecedor $fornecedor): RedirectResponse
    {
        Gate::authorize('delete', $fornecedor);

        try {
            $this->fornecedorService->archive($fornecedor);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Fornecedor arquivado com sucesso.');
    }

    /**
     * Restore a previously archived supplier (RN-007).
     */
    public function restore(RestoreFornecedorRequest $request, Fornecedor $fornecedor): RedirectResponse
    {
        try {
            $this->fornecedorService->restore($fornecedor);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Fornecedor restaurado com sucesso.');
    }

    private function nullableInputString(Request $request, string $key): ?string
    {
        $value = $request->input($key);

        return is_string($value) ? $value : null;
    }
}
