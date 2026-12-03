import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import {
    GlassBadge,
    GlassButton,
    GlassEmptyState,
    GlassField,
    GlassInput,
    GlassModal,
    GlassPanel,
    GlassSelect,
    GlassStatCard,
    GlassSwitch,
    GlassTextarea,
} from '@/components/glass-ui';
import {
    CheckIcon,
    ChevronDownIcon,
    ChevronRightIcon,
    FolderTreeIcon,
    LayersIcon,
    PencilIcon,
    PlusIcon,
    SearchIcon,
    TagIcon,
    TrashIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import { formatInteger } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import {
    destroy as destroyCategoria,
    index as categoriasIndex,
    store as storeCategoria,
    update as updateCategoria,
} from '@/routes/categorias';

type CategoriaTreeNode = {
    id: number;
    categoria_pai_id: number | null;
    categoria_pai_nome: string | null;
    nome: string;
    slug: string;
    descricao: string | null;
    ativo: boolean;
    nivel: number;
    caminho_completo: string;
    subcategorias_count: number;
    produtos_count: number;
    created_at: string | null;
    children: CategoriaTreeNode[];
};

type CategoriaPaiOption = {
    id: number;
    nome: string;
    caminho_completo: string;
    ativo: boolean;
    categoria_pai_id: number | null;
    descendentes_ids: number[];
};

type CategoriasPageProps = {
    arvore: CategoriaTreeNode[];
    totalFiltrado: number;
    opcoesPai: CategoriaPaiOption[];
    filtros: {
        busca: string;
        ativo: string;
    };
    resumo: {
        total: number;
        ativas: number;
        inativas: number;
        raizes: number;
        subcategorias: number;
    };
    canManage: boolean;
};

export default function CategoriasIndex({
    arvore,
    totalFiltrado,
    opcoesPai,
    filtros,
    resumo,
    canManage,
}: CategoriasPageProps) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [ativoFiltro, setAtivoFiltro] = useState(filtros.ativo ?? '');
    const [collapsedIds, setCollapsedIds] = useState<Record<number, boolean>>(
        {},
    );

    const [modalOpen, setModalOpen] = useState(false);
    const [editingCategory, setEditingCategory] =
        useState<CategoriaTreeNode | null>(null);
    const [deletingCategory, setDeletingCategory] =
        useState<CategoriaTreeNode | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const form = useForm({
        nome: '',
        slug: '',
        categoria_pai_id: '' as string,
        descricao: '',
        ativo: true,
    });

    const editingMeta = editingCategory
        ? opcoesPai.find((option) => option.id === editingCategory.id)
        : undefined;

    const blockedParentIds = new Set<number>(
        editingCategory
            ? [editingCategory.id, ...(editingMeta?.descendentes_ids ?? [])]
            : [],
    );

    function openCreateModal(parentId: number | null = null) {
        setEditingCategory(null);
        form.clearErrors();
        form.setData({
            nome: '',
            slug: '',
            categoria_pai_id: parentId !== null ? String(parentId) : '',
            descricao: '',
            ativo: true,
        });
        setModalOpen(true);
    }

    function openEditModal(target: CategoriaTreeNode) {
        setEditingCategory(target);
        form.clearErrors();
        form.setData({
            nome: target.nome,
            slug: target.slug,
            categoria_pai_id:
                target.categoria_pai_id !== null
                    ? String(target.categoria_pai_id)
                    : '',
            descricao: target.descricao ?? '',
            ativo: target.ativo,
        });
        setModalOpen(true);
    }

    function closeFormModal() {
        if (form.processing) {
            return;
        }

        setModalOpen(false);
        setEditingCategory(null);
    }

    function toggleCollapse(id: number) {
        setCollapsedIds((prev) => ({
            ...prev,
            [id]: !prev[id],
        }));
    }

    function expandAll() {
        setCollapsedIds({});
    }

    function collapseAll() {
        const next: Record<number, boolean> = {};
        function walk(nodes: CategoriaTreeNode[]) {
            for (const node of nodes) {
                if (node.children.length > 0) {
                    next[node.id] = true;
                    walk(node.children);
                }
            }
        }
        walk(arvore);
        setCollapsedIds(next);
    }

    function handleFilterSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const query: Record<string, string> = {};
        if (busca.trim() !== '') {
            query.busca = busca.trim();
        }
        if (ativoFiltro !== '') {
            query.ativo = ativoFiltro;
        }

        router.get(categoriasIndex.url({ query }), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function clearFilters() {
        setBusca('');
        setAtivoFiltro('');

        router.get(categoriasIndex.url(), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function handleSaveCategory(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editingCategory) {
            form.patch(updateCategoria.url(editingCategory.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setModalOpen(false);
                    setEditingCategory(null);
                },
            });
            return;
        }

        form.post(storeCategoria.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                form.reset();
            },
        });
    }

    function confirmDeleteCategory() {
        if (!deletingCategory) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyCategoria.url(deletingCategory.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsDeleting(false);
                setDeletingCategory(null);
            },
        });
    }

    function renderNode(node: CategoriaTreeNode, depth = 0) {
        const hasChildren = node.children.length > 0;
        const isCollapsed = Boolean(collapsedIds[node.id]);

        return (
            <div key={node.id} className="space-y-2">
                <div
                    className={cn(
                        'glass-subtle flex flex-col justify-between gap-3 rounded-2xl p-4 transition-colors hover:bg-white/60 sm:flex-row sm:items-center dark:hover:bg-white/6',
                        !node.ativo ? 'opacity-75' : '',
                    )}
                >
                    <div className="flex min-w-0 items-start gap-3">
                        {hasChildren ? (
                            <button
                                type="button"
                                onClick={() => toggleCollapse(node.id)}
                                aria-label={
                                    isCollapsed
                                        ? `Expandir subcategorias de ${node.nome}`
                                        : `Recolher subcategorias de ${node.nome}`
                                }
                                className="glass-panel mt-0.5 flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-xl text-slate-600 hover:text-sky-600 dark:text-slate-300 dark:hover:text-sky-400"
                            >
                                {isCollapsed ? (
                                    <ChevronRightIcon className="h-4 w-4" />
                                ) : (
                                    <ChevronDownIcon className="h-4 w-4" />
                                )}
                            </button>
                        ) : (
                            <span className="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-slate-900/4 text-slate-400 dark:bg-white/6 dark:text-slate-500">
                                <TagIcon className="h-3.5 w-3.5" />
                            </span>
                        )}

                        <div className="min-w-0 space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-semibold text-slate-900 dark:text-slate-100">
                                    {node.nome}
                                </span>
                                <span className="rounded-lg bg-slate-900/5 px-2 py-0.5 font-mono text-[11px] text-slate-600 tabular-nums dark:bg-white/8 dark:text-slate-300">
                                    /{node.slug}
                                </span>
                                {node.ativo ? (
                                    <GlassBadge tone="success" dot>
                                        Ativa
                                    </GlassBadge>
                                ) : (
                                    <GlassBadge tone="danger" dot>
                                        Inativa
                                    </GlassBadge>
                                )}
                            </div>

                            {depth === 0 && node.categoria_pai_nome && (
                                <p className="text-xs text-sky-700 dark:text-sky-300">
                                    Hierarquia: {node.caminho_completo}
                                </p>
                            )}

                            {node.descricao && (
                                <p className="line-clamp-2 text-xs text-slate-500 dark:text-slate-400">
                                    {node.descricao}
                                </p>
                            )}
                        </div>
                    </div>

                    <div className="flex shrink-0 flex-wrap items-center justify-between gap-3 sm:justify-end">
                        <div className="flex items-center gap-2 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                            <GlassBadge tone="neutral">
                                {formatInteger(node.subcategorias_count)} sub.
                            </GlassBadge>
                            <GlassBadge tone="accent">
                                {formatInteger(node.produtos_count)} prod.
                            </GlassBadge>
                        </div>

                        {canManage && (
                            <div className="inline-flex items-center gap-1.5">
                                <GlassButton
                                    variant="ghost"
                                    size="sm"
                                    title={`Criar subcategoria dentro de ${node.nome}`}
                                    onClick={() => openCreateModal(node.id)}
                                >
                                    <PlusIcon className="h-3.5 w-3.5" />
                                    <span className="hidden md:inline">
                                        Subitem
                                    </span>
                                </GlassButton>

                                <GlassButton
                                    variant="secondary"
                                    size="sm"
                                    onClick={() => openEditModal(node)}
                                >
                                    <PencilIcon className="h-3.5 w-3.5" />
                                    <span>Editar</span>
                                </GlassButton>

                                <GlassButton
                                    variant="ghost"
                                    size="sm"
                                    title="Excluir categoria"
                                    onClick={() => setDeletingCategory(node)}
                                    className="text-rose-600 hover:bg-rose-500/10 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-rose-400/15 dark:hover:text-rose-300"
                                >
                                    <TrashIcon className="h-3.5 w-3.5" />
                                </GlassButton>
                            </div>
                        )}
                    </div>
                </div>

                {hasChildren && !isCollapsed && (
                    <div className="ml-4 space-y-2 border-l border-slate-900/10 pl-4 sm:ml-6 sm:pl-5 dark:border-white/12">
                        {node.children.map((child) =>
                            renderNode(child, depth + 1),
                        )}
                    </div>
                )}
            </div>
        );
    }

    return (
        <>
            <Head title="Categorias Hierárquicas" />

            <AppLayout
                activeNav="categories"
                title="Categorias Hierárquicas"
                subtitle="Organize departamentos, linhas e subgrupos de produtos em árvore multi-nível sem ciclos."
                headerAction={
                    canManage ? (
                        <GlassButton
                            variant="primary"
                            size="md"
                            onClick={() => openCreateModal(null)}
                        >
                            <PlusIcon className="h-4 w-4" />
                            <span>Nova Categoria</span>
                        </GlassButton>
                    ) : undefined
                }
            >
                {/* KPI Summary Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Total de Categorias"
                        value={formatInteger(resumo.total)}
                        detail="Árvore classificatória multi-segmento"
                        icon={<FolderTreeIcon className="h-5 w-5" />}
                    />
                    <GlassStatCard
                        label="Categorias Raiz"
                        value={formatInteger(resumo.raizes)}
                        detail="Departamentos principais sem categoria pai"
                        icon={<LayersIcon className="h-5 w-5" />}
                        badge={{ label: 'Nível 1', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Subcategorias"
                        value={formatInteger(resumo.subcategorias)}
                        detail="Níveis derivados vinculados na hierarquia"
                        icon={<TagIcon className="h-5 w-5" />}
                        badge={{ label: 'Árvore', tone: 'neutral' }}
                    />
                    <GlassStatCard
                        label="Categorias Ativas"
                        value={formatInteger(resumo.ativas)}
                        detail={`${formatInteger(resumo.inativas)} inativa(s) no catálogo`}
                        icon={<CheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Operacional', tone: 'success' }}
                    />
                </div>

                {/* Filters & Hierarchical Tree */}
                <GlassPanel padding="lg" className="space-y-5">
                    <form
                        onSubmit={handleFilterSubmit}
                        className="grid grid-cols-1 gap-3 md:grid-cols-12"
                    >
                        <div className="md:col-span-6">
                            <GlassInput
                                type="search"
                                value={busca}
                                onChange={(event) =>
                                    setBusca(event.target.value)
                                }
                                placeholder="Buscar rapidamente por nome ou slug..."
                                aria-label="Buscar categoria por nome ou slug"
                                icon={<SearchIcon className="h-4 w-4" />}
                            />
                        </div>

                        <div className="md:col-span-3">
                            <GlassSelect
                                aria-label="Filtrar por status"
                                value={ativoFiltro}
                                onChange={(event) =>
                                    setAtivoFiltro(event.target.value)
                                }
                            >
                                <option value="">Todos os status</option>
                                <option value="1">Somente ativas</option>
                                <option value="0">Somente inativas</option>
                            </GlassSelect>
                        </div>

                        <div className="flex items-center gap-2 md:col-span-3 md:justify-end">
                            <GlassButton
                                type="submit"
                                variant="secondary"
                                size="md"
                                className="flex-1 md:flex-initial"
                            >
                                Filtrar
                            </GlassButton>
                            {(filtros.busca || filtros.ativo) && (
                                <GlassButton
                                    type="button"
                                    variant="ghost"
                                    size="md"
                                    onClick={clearFilters}
                                >
                                    Limpar
                                </GlassButton>
                            )}
                        </div>
                    </form>

                    {arvore.length > 0 && (
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-900/6 pb-3 text-xs text-slate-500 dark:border-white/8 dark:text-slate-400">
                            <span className="tabular-nums">
                                Exibindo{' '}
                                <strong className="font-semibold text-slate-700 dark:text-slate-200">
                                    {formatInteger(totalFiltrado)}
                                </strong>{' '}
                                categoria(s) organizada(s) em árvore
                            </span>

                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={expandAll}
                                    className="cursor-pointer font-medium text-sky-600 hover:underline dark:text-sky-400"
                                >
                                    Expandir todas
                                </button>
                                <span aria-hidden="true">·</span>
                                <button
                                    type="button"
                                    onClick={collapseAll}
                                    className="cursor-pointer font-medium text-slate-600 hover:underline dark:text-slate-300"
                                >
                                    Recolher subníveis
                                </button>
                            </div>
                        </div>
                    )}

                    {arvore.length === 0 ? (
                        <GlassEmptyState
                            icon={<FolderTreeIcon className="h-5 w-5" />}
                            title="Nenhuma categoria encontrada"
                            description="Crie categorias principais e subcategorias para estruturar os produtos por linha, departamento ou aplicação."
                            action={
                                canManage ? (
                                    <GlassButton
                                        variant="primary"
                                        size="sm"
                                        onClick={() => openCreateModal(null)}
                                    >
                                        <PlusIcon className="h-4 w-4" />
                                        <span>Criar Primeira Categoria</span>
                                    </GlassButton>
                                ) : undefined
                            }
                        />
                    ) : (
                        <div className="space-y-2.5">
                            {arvore.map((rootNode) => renderNode(rootNode, 0))}
                        </div>
                    )}
                </GlassPanel>
            </AppLayout>

            {/* Create / Edit Category Modal */}
            <GlassModal
                open={modalOpen}
                onClose={closeFormModal}
                size="lg"
                title={
                    editingCategory
                        ? `Editar Categoria — ${editingCategory.nome}`
                        : 'Nova Categoria'
                }
                description="Defina o posicionamento hierárquico, identificador amigável (slug) e descrição operacional."
            >
                <form onSubmit={handleSaveCategory} className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <GlassField
                            id="cat-nome"
                            label="Nome da categoria"
                            error={form.errors.nome}
                            required
                        >
                            <GlassInput
                                id="cat-nome"
                                type="text"
                                required
                                maxLength={120}
                                placeholder="Ex.: Componentes Eletrônicos"
                                value={form.data.nome}
                                hasError={Boolean(form.errors.nome)}
                                onChange={(event) =>
                                    form.setData('nome', event.target.value)
                                }
                            />
                        </GlassField>

                        <GlassField
                            id="cat-slug"
                            label="Slug identificador (opcional)"
                            hint="Gerado automaticamente a partir do nome quando deixado em branco."
                            error={form.errors.slug}
                        >
                            <GlassInput
                                id="cat-slug"
                                type="text"
                                maxLength={140}
                                placeholder="componentes-eletronicos"
                                value={form.data.slug}
                                hasError={Boolean(form.errors.slug)}
                                className="font-mono text-xs"
                                onChange={(event) =>
                                    form.setData('slug', event.target.value)
                                }
                            />
                        </GlassField>
                    </div>

                    <GlassField
                        id="cat-pai"
                        label="Categoria pai (hierarquia)"
                        hint="Subcategorias próprias são bloqueadas para impedir ciclos infinitos na árvore."
                        error={form.errors.categoria_pai_id}
                    >
                        <GlassSelect
                            id="cat-pai"
                            value={form.data.categoria_pai_id}
                            hasError={Boolean(form.errors.categoria_pai_id)}
                            onChange={(event) =>
                                form.setData(
                                    'categoria_pai_id',
                                    event.target.value,
                                )
                            }
                        >
                            <option value="">
                                Categoria raiz (nível principal)
                            </option>
                            {opcoesPai.map((option) => {
                                const isBlocked = blockedParentIds.has(
                                    option.id,
                                );

                                return (
                                    <option
                                        key={option.id}
                                        value={String(option.id)}
                                        disabled={isBlocked}
                                    >
                                        {option.caminho_completo}
                                        {!option.ativo ? ' (inativa)' : ''}
                                        {isBlocked
                                            ? ' — indisponível (própria/descendente)'
                                            : ''}
                                    </option>
                                );
                            })}
                        </GlassSelect>
                    </GlassField>

                    <GlassField
                        id="cat-descricao"
                        label="Descrição (opcional)"
                        error={form.errors.descricao}
                    >
                        <GlassTextarea
                            id="cat-descricao"
                            maxLength={1000}
                            placeholder="Observações sobre o tipo de mercadoria, peça ou insumo classificado nesta categoria..."
                            value={form.data.descricao}
                            hasError={Boolean(form.errors.descricao)}
                            onChange={(event) =>
                                form.setData('descricao', event.target.value)
                            }
                        />
                    </GlassField>

                    <div className="space-y-1.5 pt-1">
                        <GlassSwitch
                            checked={form.data.ativo}
                            onChange={(checked) =>
                                form.setData('ativo', checked)
                            }
                            label="Categoria ativa no catálogo"
                            description="Categorias inativas permanecem visíveis na árvore para consulta histórica."
                        />
                        {form.errors.ativo && (
                            <p
                                role="alert"
                                className="text-xs font-medium text-rose-600 dark:text-rose-400"
                            >
                                {form.errors.ativo}
                            </p>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-900/6 pt-4 dark:border-white/8">
                        <GlassButton
                            type="button"
                            variant="secondary"
                            onClick={closeFormModal}
                            disabled={form.processing}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="submit"
                            variant="primary"
                            disabled={form.processing}
                        >
                            <span>
                                {form.processing
                                    ? 'Salvando...'
                                    : editingCategory
                                      ? 'Salvar Alterações'
                                      : 'Criar Categoria'}
                            </span>
                        </GlassButton>
                    </div>
                </form>
            </GlassModal>

            {/* Delete Confirmation Modal (RN-007) */}
            <GlassModal
                open={deletingCategory !== null}
                onClose={() => {
                    if (!isDeleting) {
                        setDeletingCategory(null);
                    }
                }}
                size="sm"
                title="Confirmar exclusão de categoria"
                description={
                    deletingCategory
                        ? `Deseja remover a categoria "${deletingCategory.nome}"?`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isDeleting}
                            onClick={() => setDeletingCategory(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isDeleting}
                            onClick={confirmDeleteCategory}
                        >
                            <span>
                                {isDeleting
                                    ? 'Excluindo...'
                                    : 'Confirmar Exclusão'}
                            </span>
                        </GlassButton>
                    </>
                }
            >
                {deletingCategory &&
                (deletingCategory.subcategorias_count > 0 ||
                    deletingCategory.produtos_count > 0) ? (
                    <div className="space-y-2 rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs leading-relaxed text-amber-800 dark:text-amber-200">
                        <p>
                            Conforme a regra de desassociação segura{' '}
                            <strong>(RN-007)</strong>, nenhum produto ou
                            subcategoria será apagado:
                        </p>
                        <ul className="list-inside list-disc space-y-1 font-medium tabular-nums">
                            <li>
                                <strong>
                                    {formatInteger(
                                        deletingCategory.subcategorias_count,
                                    )}
                                </strong>{' '}
                                subcategoria(s) direta(s) passarão ao nível raiz
                                (`NULL`);
                            </li>
                            <li>
                                <strong>
                                    {formatInteger(
                                        deletingCategory.produtos_count,
                                    )}
                                </strong>{' '}
                                produto(s) vinculado(s) ficarão sem categoria
                                (`NULL`).
                            </li>
                        </ul>
                    </div>
                ) : (
                    <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                        Esta categoria não possui subcategorias diretas nem
                        produtos vinculados no momento e será removida sem
                        impactar outros registros.
                    </p>
                )}
            </GlassModal>
        </>
    );
}
