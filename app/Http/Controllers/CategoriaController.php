<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoriaRequest;
use App\Http\Requests\UpdateCategoriaRequest;
use App\Models\Categoria;
use App\Models\User;
use App\Repositories\CategoriaRepository;
use App\Services\CategoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoriaController extends Controller
{
    public function __construct(
        private readonly CategoriaRepository $categoriaRepository,
        private readonly CategoriaService $categoriaService,
    ) {}

    /**
     * Display the hierarchical category tree and management workspace.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Categoria::class);

        /** @var User $actor */
        $actor = $request->user();

        $filters = [
            'busca' => $request->string('busca')->trim()->toString(),
            'ativo' => $request->string('ativo')->trim()->toString(),
        ];

        $treeData = $this->categoriaService->buildTreeView($filters);

        return Inertia::render('categorias/index', [
            'arvore' => $treeData['arvore'],
            'totalFiltrado' => $treeData['totalFiltrado'],
            'opcoesPai' => $treeData['opcoesPai'],
            'filtros' => $filters,
            'resumo' => $this->categoriaRepository->summaryCounts(),
            'canManage' => $actor->can('create', Categoria::class),
        ]);
    }

    /**
     * Store a newly created category or subcategory.
     */
    public function store(StoreCategoriaRequest $request): RedirectResponse
    {
        $rawSlug = $request->input('slug');
        $rawPaiId = $request->input('categoria_pai_id');
        $rawDescricao = $request->input('descricao');

        $this->categoriaService->create([
            'nome' => $request->string('nome')->toString(),
            'slug' => is_string($rawSlug) ? $rawSlug : null,
            'categoria_pai_id' => is_numeric($rawPaiId) ? (int) $rawPaiId : null,
            'descricao' => is_string($rawDescricao) ? $rawDescricao : null,
            'ativo' => $request->boolean('ativo', true),
        ]);

        return back()->with('success', 'Categoria cadastrada com sucesso.');
    }

    /**
     * Update an existing category validating hierarchy integrity.
     */
    public function update(UpdateCategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        $rawSlug = $request->input('slug');
        $rawPaiId = $request->input('categoria_pai_id');
        $rawDescricao = $request->input('descricao');

        $this->categoriaService->update($categoria, [
            'nome' => $request->string('nome')->toString(),
            'slug' => is_string($rawSlug) ? $rawSlug : null,
            'categoria_pai_id' => is_numeric($rawPaiId) ? (int) $rawPaiId : null,
            'descricao' => is_string($rawDescricao) ? $rawDescricao : null,
            'ativo' => $request->boolean('ativo'),
        ]);

        return back()->with('success', 'Categoria atualizada com sucesso.');
    }

    /**
     * Delete a category safely detaching subcategories and products via SET NULL (RN-007).
     */
    public function destroy(Categoria $categoria): RedirectResponse
    {
        Gate::authorize('delete', $categoria);

        $impacto = $this->categoriaService->delete($categoria);

        if ($impacto['subcategorias_desvinculadas'] > 0 || $impacto['produtos_desvinculados'] > 0) {
            return back()->with(
                'success',
                sprintf(
                    'Categoria removida com sucesso. Vínculos redefinidos: %d subcategoria(s) e %d produto(s).',
                    $impacto['subcategorias_desvinculadas'],
                    $impacto['produtos_desvinculados'],
                ),
            );
        }

        return back()->with('success', 'Categoria removida com sucesso.');
    }
}
