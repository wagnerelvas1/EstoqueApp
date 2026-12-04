import { Head, Link, router } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import type { FornecedorRecord } from '@/components/fornecedor-form-modal';
import { FornecedorFormModal } from '@/components/fornecedor-form-modal';
import type { GlassTableColumn } from '@/components/glass-ui';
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
    ArchiveBoxIcon,
    BuildingStoreIcon,
    CheckIcon,
    CubeIcon,
    EyeIcon,
    PencilIcon,
    PlusIcon,
    RotateCcwIcon,
    SearchIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import { formatDocument, formatInteger } from '@/lib/formatters';
import {
    destroy as destroyFornecedor,
    index as fornecedoresIndex,
    restore as restoreFornecedor,
    show as showFornecedor,
} from '@/routes/fornecedores';
import type { PaginatedData } from '@/types/pagination';

type FornecedoresPageProps = {
    fornecedores: PaginatedData<FornecedorRecord>;
    filtros: {
        busca: string;
        status: string;
    };
    resumo: {
        total: number;
        ativos: number;
        inativos: number;
        arquivados: number;
        com_produtos: number;
    };
    canManage: boolean;
};

export default function FornecedoresIndex({
    fornecedores,
    filtros,
    resumo,
    canManage,
}: FornecedoresPageProps) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [statusFiltro, setStatusFiltro] = useState(filtros.status ?? '');

    const [modalOpen, setModalOpen] = useState(false);
    const [editingFornecedor, setEditingFornecedor] =
        useState<FornecedorRecord | null>(null);
    const [archivingFornecedor, setArchivingFornecedor] =
        useState<FornecedorRecord | null>(null);
    const [restoringFornecedor, setRestoringFornecedor] =
        useState<FornecedorRecord | null>(null);
    const [isMutatingStatus, setIsMutatingStatus] = useState(false);

    function openCreateModal() {
        setEditingFornecedor(null);
        setModalOpen(true);
    }

    function openEditModal(target: FornecedorRecord) {
        setEditingFornecedor(target);
        setModalOpen(true);
    }

    function handleFilterSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const query: Record<string, string> = {};
        if (busca.trim() !== '') {
            query.busca = busca.trim();
        }
        if (statusFiltro !== '') {
            query.status = statusFiltro;
        }

        router.get(fornecedoresIndex.url({ query }), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function clearFilters() {
        setBusca('');
        setStatusFiltro('');

        router.get(fornecedoresIndex.url(), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function confirmArchive() {
        if (!archivingFornecedor) {
            return;
        }

        setIsMutatingStatus(true);
        router.delete(destroyFornecedor.url(archivingFornecedor.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsMutatingStatus(false);
                setArchivingFornecedor(null);
            },
        });
    }

    function confirmRestore() {
        if (!restoringFornecedor) {
            return;
        }

        setIsMutatingStatus(true);
        router.post(
            restoreFornecedor.url(restoringFornecedor.id),
            { confirmacao: true },
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsMutatingStatus(false);
                    setRestoringFornecedor(null);
                },
            },
        );
    }

    const columns: GlassTableColumn<FornecedorRecord>[] = [
        {
            key: 'fornecedor',
            header: 'Fornecedor',
            render: (row) => (
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <Link
                            href={showFornecedor.url(row.id)}
                            prefetch
                            className="font-semibold text-slate-900 transition-colors hover:text-sky-600 dark:text-slate-100 dark:hover:text-sky-400"
                        >
                            {row.nome}
                        </Link>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        {row.nome_fantasia && <span>{row.nome_fantasia}</span>}
                        {row.contato_nome && (
                            <span>· Contato: {row.contato_nome}</span>
                        )}
                    </div>
                </div>
            ),
        },
        {
            key: 'documento',
            header: 'Documento',
            tabular: true,
            render: (row) => (
                <div className="space-y-0.5">
                    <p className="font-mono text-xs font-medium text-slate-700 dark:text-slate-200">
                        {formatDocument(row.documento)}
                    </p>
                    {row.inscricao_estadual && (
                        <p className="text-[11px] text-slate-500 dark:text-slate-400">
                            IE: {row.inscricao_estadual}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'contato',
            header: 'Contato & Localidade',
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="text-slate-700 dark:text-slate-200">
                        {row.email ?? row.telefone ?? '—'}
                    </p>
                    <p className="text-slate-500 dark:text-slate-400">
                        {[row.cidade, row.estado].filter(Boolean).join(' / ') ||
                            'Localidade não informada'}
                    </p>
                </div>
            ),
        },
        {
            key: 'vinculos',
            header: 'Catálogo / Mov.',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="text-xs font-medium text-slate-600 dark:text-slate-300">
                    {formatInteger(row.produtos_count)} prod. ·{' '}
                    {formatInteger(row.movimentacoes_count)} mov.
                </span>
            ),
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
                    <Link href={showFornecedor.url(row.id)} prefetch>
                        <GlassButton
                            variant="ghost"
                            size="sm"
                            title="Visualizar ficha completa e produtos vinculados"
                        >
                            <EyeIcon className="h-3.5 w-3.5" />
                            <span className="hidden xl:inline">Detalhes</span>
                        </GlassButton>
                    </Link>

                    {canManage && !row.arquivado && (
                        <>
                            <GlassButton
                                variant="secondary"
                                size="sm"
                                onClick={() => openEditModal(row)}
                            >
                                <PencilIcon className="h-3.5 w-3.5" />
                                <span>Editar</span>
                            </GlassButton>

                            <GlassButton
                                variant="ghost"
                                size="sm"
                                title="Arquivar fornecedor preservando histórico"
                                onClick={() => setArchivingFornecedor(row)}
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
                            onClick={() => setRestoringFornecedor(row)}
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
            <Head title="Fornecedores" />

            <AppLayout
                activeNav="suppliers"
                title="Fornecedores"
                subtitle="Gerencie parceiros comerciais, fabricantes e distribuidores com histórico protegido por arquivamento lógico."
                headerAction={
                    canManage ? (
                        <GlassButton
                            variant="primary"
                            size="md"
                            onClick={openCreateModal}
                        >
                            <PlusIcon className="h-4 w-4" />
                            <span>Novo Fornecedor</span>
                        </GlassButton>
                    ) : undefined
                }
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Fornecedores Ativos"
                        value={formatInteger(resumo.ativos)}
                        detail={`${formatInteger(resumo.inativos)} inativo(s) na base ativa`}
                        icon={<CheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Operacional', tone: 'success' }}
                    />
                    <GlassStatCard
                        label="Base Vigente"
                        value={formatInteger(resumo.total)}
                        detail="Pessoas jurídicas, físicas e internacionais"
                        icon={<BuildingStoreIcon className="h-5 w-5" />}
                    />
                    <GlassStatCard
                        label="Fornecedores Padrão"
                        value={formatInteger(resumo.com_produtos)}
                        detail="Atuando como referência principal de itens"
                        icon={<CubeIcon className="h-5 w-5" />}
                        badge={{ label: 'Catálogo', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Arquivados"
                        value={formatInteger(resumo.arquivados)}
                        detail="Removidos logicamente com restauração segura"
                        icon={<ArchiveBoxIcon className="h-5 w-5" />}
                        badge={{
                            label:
                                resumo.arquivados > 0 ? 'Histórico' : 'Limpo',
                            tone: resumo.arquivados > 0 ? 'warning' : 'neutral',
                        }}
                    />
                </div>

                <GlassPanel padding="lg" className="space-y-5">
                    <form
                        onSubmit={handleFilterSubmit}
                        className="grid grid-cols-1 gap-3 md:grid-cols-12"
                    >
                        <div className="md:col-span-7">
                            <GlassInput
                                type="search"
                                value={busca}
                                onChange={(event) =>
                                    setBusca(event.target.value)
                                }
                                placeholder="Buscar por razão social, fantasia, CNPJ/CPF, e-mail, telefone ou cidade..."
                                aria-label="Buscar fornecedor"
                                icon={<SearchIcon className="h-4 w-4" />}
                            />
                        </div>

                        <div className="md:col-span-3">
                            <GlassSelect
                                aria-label="Filtrar por status do fornecedor"
                                value={statusFiltro}
                                onChange={(event) =>
                                    setStatusFiltro(event.target.value)
                                }
                            >
                                <option value="">Ativos e inativos</option>
                                <option value="ativos">Somente ativos</option>
                                <option value="inativos">
                                    Somente inativos
                                </option>
                                <option value="arquivados">Arquivados</option>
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
                            {(filtros.busca || filtros.status) && (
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

                    <GlassTable
                        columns={columns}
                        rows={fornecedores.data}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={<BuildingStoreIcon className="h-5 w-5" />}
                                title="Nenhum fornecedor encontrado"
                                description="Cadastre fornecedores e fabricantes para vincular produtos do catálogo e entradas de estoque."
                                action={
                                    canManage &&
                                    statusFiltro !== 'arquivados' ? (
                                        <GlassButton
                                            variant="primary"
                                            size="sm"
                                            onClick={openCreateModal}
                                        >
                                            <PlusIcon className="h-4 w-4" />
                                            <span>Cadastrar Fornecedor</span>
                                        </GlassButton>
                                    ) : undefined
                                }
                            />
                        }
                    />

                    <GlassPagination meta={fornecedores} />
                </GlassPanel>
            </AppLayout>

            <FornecedorFormModal
                open={modalOpen}
                editing={editingFornecedor}
                onClose={() => {
                    setModalOpen(false);
                    setEditingFornecedor(null);
                }}
            />

            <GlassModal
                open={archivingFornecedor !== null}
                onClose={() => {
                    if (!isMutatingStatus) {
                        setArchivingFornecedor(null);
                    }
                }}
                size="sm"
                title="Arquivar fornecedor"
                description={
                    archivingFornecedor
                        ? `Deseja arquivar ${archivingFornecedor.nome}? Os produtos e movimentações vinculadas permanecerão preservados no histórico.`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isMutatingStatus}
                            onClick={() => setArchivingFornecedor(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isMutatingStatus}
                            onClick={confirmArchive}
                        >
                            <span>
                                {isMutatingStatus
                                    ? 'Arquivando...'
                                    : 'Confirmar Arquivamento'}
                            </span>
                        </GlassButton>
                    </>
                }
            >
                <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Fornecedores arquivados deixam de aparecer nas seleções de
                    cadastro, mas podem ser restaurados a qualquer momento pelo
                    filtro de arquivados.
                </p>
            </GlassModal>

            <GlassModal
                open={restoringFornecedor !== null}
                onClose={() => {
                    if (!isMutatingStatus) {
                        setRestoringFornecedor(null);
                    }
                }}
                size="sm"
                title="Restaurar fornecedor arquivado"
                description={
                    restoringFornecedor
                        ? `Deseja restaurar o cadastro de ${restoringFornecedor.nome}?`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isMutatingStatus}
                            onClick={() => setRestoringFornecedor(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="primary"
                            disabled={isMutatingStatus}
                            onClick={confirmRestore}
                        >
                            <span>
                                {isMutatingStatus
                                    ? 'Restaurando...'
                                    : 'Confirmar Restauração'}
                            </span>
                        </GlassButton>
                    </>
                }
            >
                <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    O fornecedor voltará imediatamente para a listagem principal
                    com todos os seus vínculos históricos intactos.
                </p>
            </GlassModal>
        </>
    );
}
