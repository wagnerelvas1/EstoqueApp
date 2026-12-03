<?php

namespace App\Http\Controllers;

use App\Enums\TipoLocalEstoque;
use App\Http\Requests\StoreLocalEstoqueRequest;
use App\Http\Requests\UpdateLocalEstoqueRequest;
use App\Models\LocalEstoque;
use App\Models\User;
use App\Repositories\LocalEstoqueRepository;
use App\Services\LocalEstoqueService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LocalEstoqueController extends Controller
{
    public function __construct(
        private readonly LocalEstoqueRepository $localEstoqueRepository,
        private readonly LocalEstoqueService $localEstoqueService,
    ) {}

    /**
     * Display the paginated management screen of stock storage locations.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', LocalEstoque::class);

        /** @var User $actor */
        $actor = $request->user();

        $filters = [
            'busca' => $request->string('busca')->trim()->toString(),
            'tipo' => $request->string('tipo')->trim()->toString(),
            'ativo' => $request->string('ativo')->trim()->toString(),
        ];

        $paginator = $this->localEstoqueRepository->paginate($filters, 10);

        return Inertia::render('locais-estoque/index', [
            'locais' => $paginator->through(static fn (LocalEstoque $local): array => [
                'id' => $local->id,
                'nome' => $local->nome,
                'codigo' => $local->codigo,
                'tipo' => $local->tipo->value,
                'tipo_label' => $local->tipo->label(),
                'tipo_tone' => $local->tipo->badgeTone(),
                'descricao' => $local->descricao,
                'endereco' => $local->endereco,
                'padrao' => $local->padrao,
                'permite_saldo_negativo' => $local->permite_saldo_negativo,
                'ativo' => $local->ativo,
                'saldos_count' => (int) ($local->saldos_count ?? 0),
                'movimentacoes_count' => (int) ($local->movimentacoes_count ?? 0),
                'created_at' => $local->created_at?->toISOString(),
            ]),
            'filtros' => $filters,
            'tiposDisponiveis' => TipoLocalEstoque::options(),
            'resumo' => $this->localEstoqueRepository->summaryCounts(),
            'canManage' => $actor->can('create', LocalEstoque::class),
        ]);
    }

    /**
     * Store a newly created stock location enforcing single default location atomicity.
     */
    public function store(StoreLocalEstoqueRequest $request): RedirectResponse
    {
        $rawDescricao = $request->input('descricao');
        $rawEndereco = $request->input('endereco');

        $this->localEstoqueService->create([
            'nome' => $request->string('nome')->toString(),
            'codigo' => $request->string('codigo')->toString(),
            'tipo' => $request->string('tipo')->toString(),
            'descricao' => is_string($rawDescricao) ? $rawDescricao : null,
            'endereco' => is_string($rawEndereco) ? $rawEndereco : null,
            'padrao' => $request->boolean('padrao'),
            'permite_saldo_negativo' => $request->boolean('permite_saldo_negativo'),
            'ativo' => $request->boolean('ativo', true),
        ]);

        return back()->with('success', 'Local de estoque cadastrado com sucesso.');
    }

    /**
     * Update an existing stock location enforcing single default location rules.
     */
    public function update(UpdateLocalEstoqueRequest $request, LocalEstoque $localEstoque): RedirectResponse
    {
        $rawDescricao = $request->input('descricao');
        $rawEndereco = $request->input('endereco');

        $this->localEstoqueService->update($localEstoque, [
            'nome' => $request->string('nome')->toString(),
            'codigo' => $request->string('codigo')->toString(),
            'tipo' => $request->string('tipo')->toString(),
            'descricao' => is_string($rawDescricao) ? $rawDescricao : null,
            'endereco' => is_string($rawEndereco) ? $rawEndereco : null,
            'padrao' => $request->boolean('padrao'),
            'permite_saldo_negativo' => $request->boolean('permite_saldo_negativo'),
            'ativo' => $request->boolean('ativo'),
        ]);

        return back()->with('success', 'Local de estoque atualizado com sucesso.');
    }

    /**
     * Delete a stock location when no balances or movements are linked (RN-007).
     */
    public function destroy(LocalEstoque $localEstoque): RedirectResponse
    {
        Gate::authorize('delete', $localEstoque);

        try {
            $this->localEstoqueService->delete($localEstoque);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Local de estoque removido com sucesso.');
    }
}
