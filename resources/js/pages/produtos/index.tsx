import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import type { BadgeTone, GlassTableColumn } from '@/components/glass-ui';
import {
    GlassBadge,
    GlassButton,
    GlassEmptyState,
    GlassInput,
    GlassModal,
    GlassPagination,
    GlassPanel,
    GlassSelect,
    GlassStatCard,
    GlassTable,
} from '@/components/glass-ui';
import {
    AlertTriangleIcon,
    ArchiveBoxIcon,
    CheckIcon,
    CubeIcon,
    EyeIcon,
    PencilIcon,
    PlusIcon,
    RotateCcwIcon,
    SearchIcon,
    ShieldCheckIcon,
    TagIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import {
    formatCurrencyBRL,
    formatInteger,
    formatQuantity,
    formatUnitCostBRL,
} from '@/lib/formatters';
import {
    create as createProduto,
    destroy as destroyProduto,
    edit as editProduto,
    index as produtosIndex,
    restore as restoreProduto,
    show as showProduto,
} from '@/routes/produtos';
import type { PaginatedData } from '@/types/pagination';

type ProdutoCatalogRow = {
    id: number;
    nome: string;
    slug: string;
    sku: string;
    codigo_barras: string | null;
    tipo: string;
    tipo_label: string;
    tipo_tone: BadgeTone;
    marca: string | null;
    modelo: string | null;
    categoria_id: number | null;
    categoria_nome: string | null;
    categoria_caminho: string | null;
    unidade_sigla: string;
    casas_decimais: number;
    fornecedor_padrao_id: number | null;
    fornecedor_nome: string | null;
    preco_custo: string;
    preco_venda: string | null;
    estoque_minimo: string;
    estoque_maximo: string | null;
    quantidade_fisica: string;
    quantidade_reservada: string;
    quantidade_disponivel: string;
    abaixo_minimo: boolean;
    controla_estoque: boolean;
    exige_numero_serie: boolean;
    atributos_count: number;
    ativo: boolean;
    arquivado: boolean;
};

type ProdutosIndexPageProps = {
    produtos: PaginatedData<ProdutoCatalogRow>;
    filtros: {
        busca: string;
        categoria_id: string;
        tipo: string;
        fornecedor_padrao_id: string;
        controla_estoque: string;
        exige_numero_serie: string;
        status: string;
    };
    opcoesFiltro: {
        tipos: Array<{ value: string; label: string; badge_tone: BadgeTone }>;
        categorias: Array<{
            id: number;
            nome: string;
            caminho_completo: string;
            ativo: boolean;
        }>;
        fornecedores: Array<{
            id: number;
            nome: string;
            nome_fantasia: string | null;
            ativo: boolean;
        }>;
    };
    resumo: {
        total: number;
        ativos: number;
        inativos: number;
        arquivados: number;
        com_serie: number;
        sem_preco_venda: number;
    };
    canManage: boolean;
};

export default function ProdutosIndex({
    produtos,
    filtros,
    opcoesFiltro,
    resumo,
    canManage,
}: ProdutosIndexPageProps) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [categoriaId, setCategoriaId] = useState(filtros.categoria_id ?? '');
    const [tipo, setTipo] = useState(filtros.tipo ?? '');
    const [fornecedorId, setFornecedorId] = useState(
        filtros.fornecedor_padrao_id ?? '',
    );
    const [controlaEstoque, setControlaEstoque] = useState(
        filtros.controla_estoque ?? '',
    );
    const [exigeSerie, setExigeSerie] = useState(
        filtros.exige_numero_serie ?? '',
    );
    const [status, setStatus] = useState(filtros.status ?? '');

    const [archivingProduto, setArchivingProduto] =
        useState<ProdutoCatalogRow | null>(null);
    const [restoringProduto, setRestoringProduto] =
        useState<ProdutoCatalogRow | null>(null);
    const [isMutating, setIsMutating] = useState(false);

    const hasActiveFilters = Boolean(
        filtros.busca ||
        filtros.categoria_id ||
        filtros.tipo ||
        filtros.fornecedor_padrao_id ||
        filtros.controla_estoque ||
        filtros.exige_numero_serie ||
        filtros.status,
    );

    function handleFilterSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const query: Record<string, string> = {};
        if (busca.trim() !== '') {
            query.busca = busca.trim();
        }
        if (categoriaId !== '') {
            query.categoria_id = categoriaId;
        }
        if (tipo !== '') {
            query.tipo = tipo;
        }
        if (fornecedorId !== '') {
            query.fornecedor_padrao_id = fornecedorId;
        }
        if (controlaEstoque !== '') {
            query.controla_estoque = controlaEstoque;
        }
        if (exigeSerie !== '') {
            query.exige_numero_serie = exigeSerie;
        }
        if (status !== '') {
            query.status = status;
        }

        router.get(produtosIndex.url({ query }), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function clearFilters() {
        setBusca('');
        setCategoriaId('');
        setTipo('');
        setFornecedorId('');
        setControlaEstoque('');
        setExigeSerie('');
        setStatus('');

        router.get(produtosIndex.url(), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function confirmArchive() {
        if (!archivingProduto) {
            return;
        }

        setIsMutating(true);
        router.delete(destroyProduto.url(archivingProduto.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsMutating(false);
                setArchivingProduto(null);
            },
        });
    }

    function confirmRestore() {
        if (!restoringProduto) {
            return;
        }

        setIsMutating(true);
        router.post(
            restoreProduto.url(restoringProduto.id),
            { confirmacao: true },
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsMutating(false);
                    setRestoringProduto(null);
                },
            },
        );
    }

    const columns: GlassTableColumn<ProdutoCatalogRow>[] = [
        {
            key: 'item',
            header: 'Produto & Códigos',
            render: (row) => (
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={showProduto.url(row.id)}
                            prefetch
                            className="font-semibold text-slate-900 transition-colors hover:text-sky-600 dark:text-slate-100 dark:hover:text-sky-400"
                        >
                            {row.nome}
                        </Link>
                        {row.exige_numero_serie && (
                            <GlassBadge tone="accent">Nº Série</GlassBadge>
                        )}
                        {row.atributos_count > 0 && (
                            <GlassBadge tone="neutral">
                                {formatInteger(row.atributos_count)} atrib.
                            </GlassBadge>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span className="rounded-md bg-slate-900/5 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-700 tabular-nums dark:bg-white/8 dark:text-slate-300">
                            {row.sku}
                        </span>
                        {row.codigo_barras && (
                            <span className="font-mono text-[11px] tabular-nums">
                                EAN: {row.codigo_barras}
                            </span>
                        )}
                        {(row.marca || row.modelo) && (
                            <span>
                                ·{' '}
                                {[row.marca, row.modelo]
                                    .filter(Boolean)
                                    .join(' ')}
                            </span>
                        )}
                    </div>
                </div>
            ),
        },
        {
            key: 'classificacao',
            header: 'Segmento & Categoria',
            render: (row) => (
                <div className="space-y-1">
                    <GlassBadge tone={row.tipo_tone} dot>
                        {row.tipo_label}
                    </GlassBadge>
                    <p className="text-xs text-slate-500 dark:text-slate-400">
                        {row.categoria_caminho ?? 'Sem categoria'}
                        {row.fornecedor_nome ? ` · ${row.fornecedor_nome}` : ''}
                    </p>
                </div>
            ),
        },
        {
            key: 'precos',
            header: 'Custo / Venda',
            align: 'right',
            tabular: true,
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="font-medium text-slate-700 dark:text-slate-200">
                        Custo: {formatUnitCostBRL(row.preco_custo)}
                    </p>
                    <p className="font-semibold text-slate-900 dark:text-slate-100">
                        {row.preco_venda !== null
                            ? formatCurrencyBRL(row.preco_venda)
                            : 'Uso interno'}
                    </p>
                </div>
            ),
        },
        {
            key: 'saldo',
            header: 'Saldo Disponível',
            align: 'right',
            tabular: true,
            render: (row) => {
                if (!row.controla_estoque) {
                    return <GlassBadge tone="neutral">Sem controle</GlassBadge>;
                }

                return (
                    <div className="space-y-0.5 text-xs">
                        <div className="flex items-center justify-end gap-1.5">
                            {row.abaixo_minimo && (
                                <span
                                    title="Disponível igual ou abaixo do estoque mínimo"
                                    className="text-amber-500 dark:text-amber-400"
                                >
                                    <AlertTriangleIcon className="h-3.5 w-3.5" />
                                </span>
                            )}
                            <span className="font-semibold text-slate-900 dark:text-slate-100">
                                {formatQuantity(
                                    row.quantidade_disponivel,
                                    row.casas_decimais,
                                    row.unidade_sigla,
                                )}
                            </span>
                        </div>
                        <p className="text-[11px] text-slate-500 dark:text-slate-400">
                            Fís:{' '}
                            {formatQuantity(
                                row.quantidade_fisica,
                                row.casas_decimais,
                            )}{' '}
                            · Res:{' '}
                            {formatQuantity(
                                row.quantidade_reservada,
                                row.casas_decimais,
                            )}
                        </p>
                    </div>
                );
            },
        },
        {
            key: 'status',
            header: 'Status',
            render: (row) => {
                if (row.arquivado) {
                    return (
                        <GlassBadge tone="warning" dot>
                            Arquivado
                        </GlassBadge>
                    );
                }

                return row.ativo ? (
                    <GlassBadge tone="success" dot>
                        Ativo
                    </GlassBadge>
                ) : (
                    <GlassBadge tone="danger" dot>
                        Inativo
                    </GlassBadge>
                );
            },
        },
        {
            key: 'acoes',
            header: 'Ações',
            align: 'right',
            render: (row) => (
                <div className="inline-flex items-center justify-end gap-1.5">
                    <Link href={showProduto.url(row.id)} prefetch>
                        <GlassButton
                            variant="ghost"
                            size="sm"
                            title="Abrir Ficha 360º do Produto"
                        >
                            <EyeIcon className="h-3.5 w-3.5" />
                            <span className="hidden xl:inline">Ficha 360º</span>
                        </GlassButton>
                    </Link>

                    {canManage && !row.arquivado && (
                        <>
                            <Link href={editProduto.url(row.id)} prefetch>
                                <GlassButton variant="secondary" size="sm">
                                    <PencilIcon className="h-3.5 w-3.5" />
                                    <span>Editar</span>
                                </GlassButton>
                            </Link>

                            <GlassButton
                                variant="ghost"
                                size="sm"
                                title="Arquivar produto"
                                onClick={() => setArchivingProduto(row)}
                                className="text-rose-600 hover:bg-rose-500/10 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-rose-400/15 dark:hover:text-rose-300"
                            >
                                <ArchiveBoxIcon className="h-3.5 w-3.5" />
                            </GlassButton>
                        </>
                    )}

                    {canManage && row.arquivado && (
                        <GlassButton
                            variant="secondary"
                            size="sm"
                            onClick={() => setRestoringProduto(row)}
                        >
                            <RotateCcwIcon className="h-3.5 w-3.5 text-emerald-600 dark:text-emerald-400" />
                            <span>Restaurar</span>
                        </GlassButton>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Catálogo de Produtos" />

            <AppLayout
                activeNav="products"
                title="Catálogo de Produtos"
                subtitle="Produtos comerciais, peças técnicas, insumos, matérias-primas e kits parametrizados com atributos livres."
                headerAction={
                    canManage ? (
                        <Link href={createProduto.url()} prefetch>
                            <GlassButton variant="primary" size="md">
                                <PlusIcon className="h-4 w-4" />
                                <span>Novo Produto</span>
                            </GlassButton>
                        </Link>
                    ) : undefined
                }
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Produtos Ativos"
                        value={formatInteger(resumo.ativos)}
                        detail={`${formatInteger(resumo.inativos)} inativo(s) no catálogo`}
                        icon={<CheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Operacional', tone: 'success' }}
                    />
                    <GlassStatCard
                        label="Total Vigente"
                        value={formatInteger(resumo.total)}
                        detail="Itens não arquivados em todos os segmentos"
                        icon={<CubeIcon className="h-5 w-5" />}
                    />
                    <GlassStatCard
                        label="Rastreio por Nº de Série"
                        value={formatInteger(resumo.com_serie)}
                        detail="Exigem unidades inteiras e controle estrito"
                        icon={<ShieldCheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Serializados', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Insumos s/ Venda · Arq."
                        value={`${formatInteger(resumo.sem_preco_venda)} / ${formatInteger(resumo.arquivados)}`}
                        detail="Itens de consumo interno vs. arquivados"
                        icon={<TagIcon className="h-5 w-5" />}
                    />
                </div>

                <GlassPanel padding="lg" className="space-y-5">
                    <form onSubmit={handleFilterSubmit} className="space-y-3">
                        <div className="grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div className="md:col-span-5">
                                <GlassInput
                                    type="search"
                                    value={busca}
                                    onChange={(event) =>
                                        setBusca(event.target.value)
                                    }
                                    placeholder="Buscar por nome, SKU, código de barras, marca ou modelo..."
                                    aria-label="Buscar produto no catálogo"
                                    icon={<SearchIcon className="h-4 w-4" />}
                                />
                            </div>

                            <div className="md:col-span-4">
                                <GlassSelect
                                    aria-label="Filtrar por categoria e subcategorias"
                                    value={categoriaId}
                                    onChange={(event) =>
                                        setCategoriaId(event.target.value)
                                    }
                                >
                                    <option value="">
                                        Todas as categorias (inclui
                                        subcategorias)
                                    </option>
                                    {opcoesFiltro.categorias.map((cat) => (
                                        <option
                                            key={cat.id}
                                            value={String(cat.id)}
                                        >
                                            {cat.caminho_completo}
                                        </option>
                                    ))}
                                </GlassSelect>
                            </div>

                            <div className="md:col-span-3">
                                <GlassSelect
                                    aria-label="Filtrar por tipo de item"
                                    value={tipo}
                                    onChange={(event) =>
                                        setTipo(event.target.value)
                                    }
                                >
                                    <option value="">Todos os tipos</option>
                                    {opcoesFiltro.tipos.map((opt) => (
                                        <option
                                            key={opt.value}
                                            value={opt.value}
                                        >
                                            {opt.label}
                                        </option>
                                    ))}
                                </GlassSelect>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-3 md:grid-cols-12">
                            <div className="md:col-span-4">
                                <GlassSelect
                                    aria-label="Filtrar por fornecedor padrão"
                                    value={fornecedorId}
                                    onChange={(event) =>
                                        setFornecedorId(event.target.value)
                                    }
                                >
                                    <option value="">
                                        Todos os fornecedores padrão
                                    </option>
                                    {opcoesFiltro.fornecedores.map((forn) => (
                                        <option
                                            key={forn.id}
                                            value={String(forn.id)}
                                        >
                                            {forn.nome_fantasia
                                                ? `${forn.nome} (${forn.nome_fantasia})`
                                                : forn.nome}
                                        </option>
                                    ))}
                                </GlassSelect>
                            </div>

                            <div className="md:col-span-2">
                                <GlassSelect
                                    aria-label="Filtrar por controle de estoque"
                                    value={controlaEstoque}
                                    onChange={(event) =>
                                        setControlaEstoque(event.target.value)
                                    }
                                >
                                    <option value="">Controle estoque</option>
                                    <option value="1">Controla saldo</option>
                                    <option value="0">Sem controle</option>
                                </GlassSelect>
                            </div>

                            <div className="md:col-span-2">
                                <GlassSelect
                                    aria-label="Filtrar por número de série"
                                    value={exigeSerie}
                                    onChange={(event) =>
                                        setExigeSerie(event.target.value)
                                    }
                                >
                                    <option value="">Nº de série</option>
                                    <option value="1">Exige nº série</option>
                                    <option value="0">Sem nº série</option>
                                </GlassSelect>
                            </div>

                            <div className="md:col-span-2">
                                <GlassSelect
                                    aria-label="Filtrar por status do produto"
                                    value={status}
                                    onChange={(event) =>
                                        setStatus(event.target.value)
                                    }
                                >
                                    <option value="">Ativos e inativos</option>
                                    <option value="ativos">
                                        Somente ativos
                                    </option>
                                    <option value="inativos">
                                        Somente inativos
                                    </option>
                                    <option value="arquivados">
                                        Arquivados
                                    </option>
                                </GlassSelect>
                            </div>

                            <div className="flex items-center gap-2 md:col-span-2 md:justify-end">
                                <GlassButton
                                    type="submit"
                                    variant="secondary"
                                    size="md"
                                    className="flex-1 md:flex-initial"
                                >
                                    Filtrar
                                </GlassButton>
                                {hasActiveFilters && (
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
                        </div>
                    </form>

                    <GlassTable
                        columns={columns}
                        rows={produtos.data}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={<CubeIcon className="h-5 w-5" />}
                                title="Nenhum produto encontrado"
                                description="Cadastre produtos comerciais, peças de assistência, insumos ou kits para iniciar a gestão de saldos."
                                action={
                                    canManage && status !== 'arquivados' ? (
                                        <Link
                                            href={createProduto.url()}
                                            prefetch
                                        >
                                            <GlassButton
                                                variant="primary"
                                                size="sm"
                                            >
                                                <PlusIcon className="h-4 w-4" />
                                                <span>Cadastrar Produto</span>
                                            </GlassButton>
                                        </Link>
                                    ) : undefined
                                }
                            />
                        }
                    />

                    <GlassPagination meta={produtos} />
                </GlassPanel>
            </AppLayout>

            <GlassModal
                open={archivingProduto !== null}
                onClose={() => {
                    if (!isMutating) {
                        setArchivingProduto(null);
                    }
                }}
                size="sm"
                title="Arquivar produto do catálogo"
                description={
                    archivingProduto
                        ? `Deseja arquivar ${archivingProduto.nome} (${archivingProduto.sku})?`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isMutating}
                            onClick={() => setArchivingProduto(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isMutating}
                            onClick={confirmArchive}
                        >
                            <span>
                                {isMutating
                                    ? 'Arquivando...'
                                    : 'Confirmar Arquivamento'}
                            </span>
                        </GlassButton>
                    </>
                }
            >
                <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Por segurança patrimonial, o arquivamento só é concluído se
                    não houver saldo físico positivo nem reservas ativas em
                    nenhum local de estoque.
                </p>
            </GlassModal>

            <GlassModal
                open={restoringProduto !== null}
                onClose={() => {
                    if (!isMutating) {
                        setRestoringProduto(null);
                    }
                }}
                size="sm"
                title="Restaurar produto arquivado"
                description={
                    restoringProduto
                        ? `Deseja restaurar o produto ${restoringProduto.nome} (${restoringProduto.sku})?`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isMutating}
                            onClick={() => setRestoringProduto(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="primary"
                            disabled={isMutating}
                            onClick={confirmRestore}
                        >
                            <span>
                                {isMutating
                                    ? 'Restaurando...'
                                    : 'Confirmar Restauração'}
                            </span>
                        </GlassButton>
                    </>
                }
            >
                <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    O item voltará ao catálogo com todos os seus atributos,
                    vínculos e histórico de movimentações preservados.
                </p>
            </GlassModal>
        </>
    );
}
