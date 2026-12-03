<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUnidadeMedidaRequest;
use App\Http\Requests\UpdateUnidadeMedidaRequest;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Repositories\UnidadeMedidaRepository;
use App\Services\UnidadeMedidaService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UnidadeMedidaController extends Controller
{
    public function __construct(
        private readonly UnidadeMedidaRepository $unidadeMedidaRepository,
        private readonly UnidadeMedidaService $unidadeMedidaService,
    ) {}

    /**
     * Display the paginated management screen of units of measure.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', UnidadeMedida::class);

        /** @var User $actor */
        $actor = $request->user();

        $filters = [
            'busca' => $request->string('busca')->trim()->toString(),
            'ativo' => $request->string('ativo')->trim()->toString(),
            'fracionamento' => $request->string('fracionamento')->trim()->toString(),
        ];

        $paginator = $this->unidadeMedidaRepository->paginate($filters, 10);

        return Inertia::render('unidades-medida/index', [
            'unidades' => $paginator->through(static fn (UnidadeMedida $unidade): array => [
                'id' => $unidade->id,
                'nome' => $unidade->nome,
                'sigla' => $unidade->sigla,
                'permite_fracionamento' => $unidade->permite_fracionamento,
                'casas_decimais' => $unidade->casas_decimais,
                'ativo' => $unidade->ativo,
                'produtos_count' => (int) ($unidade->produtos_count ?? 0),
                'created_at' => $unidade->created_at?->toISOString(),
            ]),
            'filtros' => $filters,
            'resumo' => $this->unidadeMedidaRepository->summaryCounts(),
            'canManage' => $actor->can('create', UnidadeMedida::class),
        ]);
    }

    /**
     * Store a newly created unit of measure.
     */
    public function store(StoreUnidadeMedidaRequest $request): RedirectResponse
    {
        $this->unidadeMedidaService->create([
            'nome' => $request->string('nome')->toString(),
            'sigla' => $request->string('sigla')->toString(),
            'permite_fracionamento' => $request->boolean('permite_fracionamento'),
            'casas_decimais' => $request->integer('casas_decimais', 0),
            'ativo' => $request->boolean('ativo', true),
        ]);

        return back()->with('success', 'Unidade de medida cadastrada com sucesso.');
    }

    /**
     * Update an existing unit of measure.
     */
    public function update(UpdateUnidadeMedidaRequest $request, UnidadeMedida $unidadeMedida): RedirectResponse
    {
        $this->unidadeMedidaService->update($unidadeMedida, [
            'nome' => $request->string('nome')->toString(),
            'sigla' => $request->string('sigla')->toString(),
            'permite_fracionamento' => $request->boolean('permite_fracionamento'),
            'casas_decimais' => $request->integer('casas_decimais', 0),
            'ativo' => $request->boolean('ativo'),
        ]);

        return back()->with('success', 'Unidade de medida atualizada com sucesso.');
    }

    /**
     * Delete a unit of measure when no catalog products depend on it (RN-007).
     */
    public function destroy(UnidadeMedida $unidadeMedida): RedirectResponse
    {
        Gate::authorize('delete', $unidadeMedida);

        try {
            $this->unidadeMedidaService->delete($unidadeMedida);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Unidade de medida removida com sucesso.');
    }
}
