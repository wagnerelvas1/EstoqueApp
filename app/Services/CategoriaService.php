<?php

namespace App\Services;

use App\Models\Categoria;
use App\Repositories\CategoriaRepository;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoriaService
{
    public function __construct(
        private readonly CategoriaRepository $categoriaRepository,
    ) {}

    /**
     * Build the hierarchical tree view and parent selector metadata without N+1 queries.
     *
     * @param  array{busca?: string, ativo?: string}  $filters
     * @return array{
     *     arvore: list<array<string, mixed>>,
     *     totalFiltrado: int,
     *     opcoesPai: list<array{id: int, nome: string, caminho_completo: string, ativo: bool, categoria_pai_id: int|null, descendentes_ids: list<int>}>
     * }
     */
    public function buildTreeView(array $filters = []): array
    {
        $todas = $this->categoriaRepository->listAllOrdered();

        /** @var array<int, Categoria> $porId */
        $porId = [];
        /** @var array<int, list<int>> $filhosDiretos */
        $filhosDiretos = [];

        foreach ($todas as $item) {
            $porId[$item->id] = $item;
            if ($item->categoria_pai_id !== null) {
                $filhosDiretos[$item->categoria_pai_id][] = $item->id;
            }
        }

        /** @var array<int, array{caminho: string, nivel: int}> $caminhos */
        $caminhos = [];
        foreach ($todas as $item) {
            $caminhos[$item->id] = $this->computePathAndDepth($item->id, $porId);
        }

        $opcoesPai = [];
        foreach ($todas as $item) {
            $opcoesPai[] = [
                'id' => $item->id,
                'nome' => $item->nome,
                'caminho_completo' => $caminhos[$item->id]['caminho'],
                'ativo' => $item->ativo,
                'categoria_pai_id' => $item->categoria_pai_id,
                'descendentes_ids' => $this->collectDescendants($item->id, $filhosDiretos),
            ];
        }

        usort(
            $opcoesPai,
            static fn (array $a, array $b): int => strcmp($a['caminho_completo'], $b['caminho_completo']),
        );

        $filtradas = $this->categoriaRepository->listFiltered($filters);

        /** @var array<int, true> $idsNoFiltro */
        $idsNoFiltro = [];
        foreach ($filtradas as $item) {
            $idsNoFiltro[$item->id] = true;
        }

        /** @var array<int, list<Categoria>> $agrupadasPorPai */
        $agrupadasPorPai = [];
        /** @var list<Categoria> $raizesVisiveis */
        $raizesVisiveis = [];

        foreach ($filtradas as $item) {
            $paiId = $item->categoria_pai_id;
            if ($paiId !== null && isset($idsNoFiltro[$paiId])) {
                $agrupadasPorPai[$paiId][] = $item;
            } else {
                $raizesVisiveis[] = $item;
            }
        }

        $arvore = array_map(
            fn (Categoria $raiz): array => $this->serializeTreeNode(
                $raiz,
                $agrupadasPorPai,
                $caminhos,
                [$raiz->id => true],
            ),
            $raizesVisiveis,
        );

        return [
            'arvore' => $arvore,
            'totalFiltrado' => $filtradas->count(),
            'opcoesPai' => $opcoesPai,
        ];
    }

    /**
     * @param  array{nome: string, slug: string|null, categoria_pai_id: int|null, descricao: string|null, ativo: bool}  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): Categoria
    {
        $this->assertValidHierarchy(null, $data['categoria_pai_id']);

        $slug = $this->resolveUniqueSlug($data['slug'], $data['nome']);

        return $this->categoriaRepository->create([
            'categoria_pai_id' => $data['categoria_pai_id'],
            'nome' => trim($data['nome']),
            'slug' => $slug,
            'descricao' => $this->normalizeOptionalText($data['descricao']),
            'ativo' => $data['ativo'],
        ]);
    }

    /**
     * @param  array{nome: string, slug: string|null, categoria_pai_id: int|null, descricao: string|null, ativo: bool}  $data
     *
     * @throws ValidationException
     */
    public function update(Categoria $categoria, array $data): Categoria
    {
        $this->assertValidHierarchy($categoria, $data['categoria_pai_id']);

        $slug = $this->resolveUniqueSlug($data['slug'], $data['nome'], $categoria->id);

        return $this->categoriaRepository->update($categoria, [
            'categoria_pai_id' => $data['categoria_pai_id'],
            'nome' => trim($data['nome']),
            'slug' => $slug,
            'descricao' => $this->normalizeOptionalText($data['descricao']),
            'ativo' => $data['ativo'],
        ]);
    }

    /**
     * Delete a category safely while reporting nullified sub-items and products (RN-007).
     *
     * @return array{subcategorias_desvinculadas: int, produtos_desvinculados: int}
     */
    public function delete(Categoria $categoria): array
    {
        $impacto = [
            'subcategorias_desvinculadas' => $this->categoriaRepository->countDirectSubcategorias($categoria),
            'produtos_desvinculados' => $this->categoriaRepository->countLinkedProdutos($categoria),
        ];

        $this->categoriaRepository->delete($categoria);

        return $impacto;
    }

    /**
     * Prevent self-parenting and descendant cycles in the category tree.
     *
     * @throws ValidationException
     */
    private function assertValidHierarchy(?Categoria $current, ?int $categoriaPaiId): void
    {
        if ($categoriaPaiId === null) {
            return;
        }

        if ($current !== null && $categoriaPaiId === $current->id) {
            throw ValidationException::withMessages([
                'categoria_pai_id' => 'Uma categoria não pode definir a si mesma como categoria pai.',
            ]);
        }

        $mapaPais = $this->categoriaRepository->parentMap();

        if (! array_key_exists($categoriaPaiId, $mapaPais)) {
            throw ValidationException::withMessages([
                'categoria_pai_id' => 'A categoria pai selecionada não existe.',
            ]);
        }

        if ($current === null) {
            return;
        }

        $atualId = $categoriaPaiId;
        $visitados = [$current->id => true];

        while ($atualId !== null) {
            if ($atualId === $current->id) {
                throw ValidationException::withMessages([
                    'categoria_pai_id' => 'Não é permitido selecionar uma subcategoria descendente como categoria pai.',
                ]);
            }

            if (isset($visitados[$atualId])) {
                break;
            }

            $visitados[$atualId] = true;
            $atualId = $mapaPais[$atualId] ?? null;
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

            $normalized = mb_substr($normalized, 0, 140);

            if ($this->categoriaRepository->slugExists($normalized, $ignoreId)) {
                throw ValidationException::withMessages([
                    'slug' => 'Já existe uma categoria cadastrada com este slug.',
                ]);
            }

            return $normalized;
        }

        $base = Str::slug(trim($nome));
        if ($base === '') {
            $base = 'categoria';
        }

        $base = mb_substr($base, 0, 130);
        $candidate = $base;
        $suffix = 2;

        while ($this->categoriaRepository->slugExists($candidate, $ignoreId)) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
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
     * @param  array<int, Categoria>  $porId
     * @return array{caminho: string, nivel: int}
     */
    private function computePathAndDepth(int $id, array $porId): array
    {
        $partes = [];
        $visitados = [];
        $atual = $porId[$id] ?? null;

        while ($atual !== null && ! isset($visitados[$atual->id])) {
            $visitados[$atual->id] = true;
            array_unshift($partes, $atual->nome);
            $atual = $atual->categoria_pai_id !== null ? ($porId[$atual->categoria_pai_id] ?? null) : null;
        }

        return [
            'caminho' => implode(' › ', $partes),
            'nivel' => max(0, count($partes) - 1),
        ];
    }

    /**
     * @param  array<int, list<int>>  $filhosDiretos
     * @return list<int>
     */
    private function collectDescendants(int $id, array $filhosDiretos): array
    {
        $descendentes = [];
        $fila = $filhosDiretos[$id] ?? [];
        $visitados = [$id => true];

        while ($fila !== []) {
            $atual = array_shift($fila);
            if (isset($visitados[$atual])) {
                continue;
            }

            $visitados[$atual] = true;
            $descendentes[] = $atual;

            foreach ($filhosDiretos[$atual] ?? [] as $neto) {
                $fila[] = $neto;
            }
        }

        return $descendentes;
    }

    /**
     * @param  array<int, list<Categoria>>  $agrupadasPorPai
     * @param  array<int, array{caminho: string, nivel: int}>  $caminhos
     * @param  array<int, true>  $ancestraisRenderizados
     * @return array<string, mixed>
     */
    private function serializeTreeNode(
        Categoria $categoria,
        array $agrupadasPorPai,
        array $caminhos,
        array $ancestraisRenderizados,
    ): array {
        $filhos = [];

        foreach ($agrupadasPorPai[$categoria->id] ?? [] as $filha) {
            if (isset($ancestraisRenderizados[$filha->id])) {
                continue;
            }

            $proximosAncestrais = $ancestraisRenderizados;
            $proximosAncestrais[$filha->id] = true;

            $filhos[] = $this->serializeTreeNode(
                $filha,
                $agrupadasPorPai,
                $caminhos,
                $proximosAncestrais,
            );
        }

        $metaCaminho = $caminhos[$categoria->id] ?? [
            'caminho' => $categoria->nome,
            'nivel' => 0,
        ];

        return [
            'id' => $categoria->id,
            'categoria_pai_id' => $categoria->categoria_pai_id,
            'categoria_pai_nome' => $categoria->categoriaPai?->nome,
            'nome' => $categoria->nome,
            'slug' => $categoria->slug,
            'descricao' => $categoria->descricao,
            'ativo' => $categoria->ativo,
            'nivel' => $metaCaminho['nivel'],
            'caminho_completo' => $metaCaminho['caminho'],
            'subcategorias_count' => (int) ($categoria->subcategorias_count ?? 0),
            'produtos_count' => (int) ($categoria->produtos_count ?? 0),
            'created_at' => $categoria->created_at?->toISOString(),
            'children' => $filhos,
        ];
    }
}
