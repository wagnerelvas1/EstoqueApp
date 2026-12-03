import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import type { GlassTableColumn } from '@/components/glass-ui';
import {
    GlassBadge,
    GlassButton,
    GlassEmptyState,
    GlassField,
    GlassInput,
    GlassModal,
    GlassPagination,
    GlassPanel,
    GlassSelect,
    GlassStatCard,
    GlassSwitch,
    GlassTable,
} from '@/components/glass-ui';
import {
    AlertTriangleIcon,
    CheckIcon,
    CubeIcon,
    PencilIcon,
    PlusIcon,
    ScaleIcon,
    SearchIcon,
    SlidersIcon,
    TrashIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import {
    formatDatePtBr,
    formatInteger,
    formatQuantity,
} from '@/lib/formatters';
import {
    destroy as destroyUnidade,
    index as unidadesIndex,
    store as storeUnidade,
    update as updateUnidade,
} from '@/routes/unidades-medida';
import type { PaginatedData } from '@/types/pagination';

type UnidadeMedidaRow = {
    id: number;
    nome: string;
    sigla: string;
    permite_fracionamento: boolean;
    casas_decimais: number;
    ativo: boolean;
    produtos_count: number;
    created_at: string | null;
};

type UnidadesMedidaPageProps = {
    unidades: PaginatedData<UnidadeMedidaRow>;
    filtros: {
        busca: string;
        ativo: string;
        fracionamento: string;
    };
    resumo: {
        total: number;
        ativas: number;
        inativas: number;
        fracionaveis: number;
    };
    canManage: boolean;
};

export default function UnidadesMedidaIndex({
    unidades,
    filtros,
    resumo,
    canManage,
}: UnidadesMedidaPageProps) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [ativoFiltro, setAtivoFiltro] = useState(filtros.ativo ?? '');
    const [fracionamentoFiltro, setFracionamentoFiltro] = useState(
        filtros.fracionamento ?? '',
    );

    const [modalOpen, setModalOpen] = useState(false);
    const [editingUnit, setEditingUnit] = useState<UnidadeMedidaRow | null>(
        null,
    );
    const [deletingUnit, setDeletingUnit] = useState<UnidadeMedidaRow | null>(
        null,
    );
    const [isDeleting, setIsDeleting] = useState(false);

    const form = useForm({
        nome: '',
        sigla: '',
        permite_fracionamento: false,
        casas_decimais: 0,
        ativo: true,
    });

    function openCreateModal() {
        setEditingUnit(null);
        form.clearErrors();
        form.setData({
            nome: '',
            sigla: '',
            permite_fracionamento: false,
            casas_decimais: 0,
            ativo: true,
        });
        setModalOpen(true);
    }

    function openEditModal(target: UnidadeMedidaRow) {
        setEditingUnit(target);
        form.clearErrors();
        form.setData({
            nome: target.nome,
            sigla: target.sigla,
            permite_fracionamento: target.permite_fracionamento,
            casas_decimais: target.permite_fracionamento
                ? target.casas_decimais
                : 0,
            ativo: target.ativo,
        });
        setModalOpen(true);
    }

    function closeFormModal() {
        if (form.processing) {
            return;
        }

        setModalOpen(false);
        setEditingUnit(null);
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
        if (fracionamentoFiltro !== '') {
            query.fracionamento = fracionamentoFiltro;
        }

        router.get(unidadesIndex.url({ query }), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function clearFilters() {
        setBusca('');
        setAtivoFiltro('');
        setFracionamentoFiltro('');

        router.get(unidadesIndex.url(), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function handleFracionamentoChange(checked: boolean) {
        form.setData({
            ...form.data,
            permite_fracionamento: checked,
            casas_decimais: checked
                ? form.data.casas_decimais >= 1 && form.data.casas_decimais <= 4
                    ? form.data.casas_decimais
                    : 2
                : 0,
        });
    }

    function handleSaveUnit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editingUnit) {
            form.patch(updateUnidade.url(editingUnit.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setModalOpen(false);
                    setEditingUnit(null);
                },
            });
            return;
        }

        form.post(storeUnidade.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                form.reset();
            },
        });
    }

    function confirmDeleteUnit() {
        if (!deletingUnit) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyUnidade.url(deletingUnit.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsDeleting(false);
                setDeletingUnit(null);
            },
        });
    }

    const baseColumns: GlassTableColumn<UnidadeMedidaRow>[] = [
        {
            key: 'unidade',
            header: 'Unidade & Sigla',
            render: (row) => (
                <div className="flex items-center gap-3">
                    <span className="glass-subtle inline-flex min-w-12 items-center justify-center rounded-xl px-2.5 py-1 text-xs font-semibold tracking-wider text-sky-700 tabular-nums dark:text-sky-300">
                        {row.sigla}
                    </span>
                    <div>
                        <p className="font-medium text-slate-900 dark:text-slate-100">
                            {row.nome}
                        </p>
                        <p className="text-xs text-slate-500 tabular-nums dark:text-slate-400">
                            Ex.:{' '}
                            {formatQuantity(
                                row.permite_fracionamento ? 1.25 : 10,
                                row.casas_decimais,
                                row.sigla,
                            )}
                        </p>
                    </div>
                </div>
            ),
        },
        {
            key: 'precisao',
            header: 'Fracionamento & Precisão',
            render: (row) =>
                row.permite_fracionamento ? (
                    <div className="space-y-0.5">
                        <GlassBadge tone="accent" dot>
                            Fracionável · {row.casas_decimais}{' '}
                            {row.casas_decimais === 1 ? 'casa' : 'casas'}
                        </GlassBadge>
                    </div>
                ) : (
                    <GlassBadge tone="neutral">Inteira · 0 casas</GlassBadge>
                ),
        },
        {
            key: 'status',
            header: 'Status',
            render: (row) =>
                row.ativo ? (
                    <GlassBadge tone="success" dot>
                        Ativa
                    </GlassBadge>
                ) : (
                    <GlassBadge tone="danger" dot>
                        Inativa
                    </GlassBadge>
                ),
        },
        {
            key: 'produtos',
            header: 'Produtos',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="font-medium text-slate-700 dark:text-slate-200">
                    {formatInteger(row.produtos_count)}
                </span>
            ),
        },
        {
            key: 'cadastro',
            header: 'Cadastrada em',
            tabular: true,
            render: (row) => (
                <span className="text-xs text-slate-500 dark:text-slate-400">
                    {formatDatePtBr(row.created_at)}
                </span>
            ),
        },
    ];

    if (canManage) {
        baseColumns.push({
            key: 'acoes',
            header: 'Ações',
            align: 'right',
            render: (row) => (
                <div className="inline-flex items-center justify-end gap-1.5">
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
                        title="Excluir unidade de medida"
                        onClick={() => setDeletingUnit(row)}
                        className="text-rose-600 hover:bg-rose-500/10 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-rose-400/15 dark:hover:text-rose-300"
                    >
                        <TrashIcon className="h-3.5 w-3.5" />
                    </GlassButton>
                </div>
            ),
        });
    }

    return (
        <>
            <Head title="Unidades de Medida" />

            <AppLayout
                activeNav="units"
                title="Unidades de Medida"
                subtitle="Parametrize siglas, regras de fracionamento e precisão decimal dos itens do catálogo."
                headerAction={
                    canManage ? (
                        <GlassButton
                            variant="primary"
                            size="md"
                            onClick={openCreateModal}
                        >
                            <PlusIcon className="h-4 w-4" />
                            <span>Nova Unidade</span>
                        </GlassButton>
                    ) : undefined
                }
            >
                {/* KPI Summary Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Total Cadastradas"
                        value={formatInteger(resumo.total)}
                        detail="Unidades de contagem, peso, volume e comprimento"
                        icon={<ScaleIcon className="h-5 w-5" />}
                    />
                    <GlassStatCard
                        label="Unidades Ativas"
                        value={formatInteger(resumo.ativas)}
                        detail="Disponíveis para novos produtos no catálogo"
                        icon={<CheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Operacional', tone: 'success' }}
                    />
                    <GlassStatCard
                        label="Fracionáveis"
                        value={formatInteger(resumo.fracionaveis)}
                        detail="Aceitam decimais de 1 até 4 casas (DECIMAL 15,4)"
                        icon={<SlidersIcon className="h-5 w-5" />}
                        badge={{ label: 'Precisão', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Unidades Inativas"
                        value={formatInteger(resumo.inativas)}
                        detail="Ocultas em novos cadastros mantendo histórico"
                        icon={<AlertTriangleIcon className="h-5 w-5" />}
                        badge={{
                            label:
                                resumo.inativas > 0 ? 'Suspensas' : 'Nenhuma',
                            tone: resumo.inativas > 0 ? 'warning' : 'neutral',
                        }}
                    />
                </div>

                {/* Filters & Paginated Table */}
                <GlassPanel padding="lg" className="space-y-5">
                    <form
                        onSubmit={handleFilterSubmit}
                        className="grid grid-cols-1 gap-3 md:grid-cols-12"
                    >
                        <div className="md:col-span-5">
                            <GlassInput
                                type="search"
                                value={busca}
                                onChange={(event) =>
                                    setBusca(event.target.value)
                                }
                                placeholder="Buscar por nome ou sigla (ex.: UN, KG, Metro)..."
                                aria-label="Buscar unidade por nome ou sigla"
                                icon={<SearchIcon className="h-4 w-4" />}
                            />
                        </div>

                        <div className="md:col-span-3">
                            <GlassSelect
                                aria-label="Filtrar por fracionamento"
                                value={fracionamentoFiltro}
                                onChange={(event) =>
                                    setFracionamentoFiltro(event.target.value)
                                }
                            >
                                <option value="">Todo fracionamento</option>
                                <option value="0">Somente inteiras</option>
                                <option value="1">Somente fracionáveis</option>
                            </GlassSelect>
                        </div>

                        <div className="md:col-span-2">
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

                        <div className="flex items-center gap-2 md:col-span-2 md:justify-end">
                            <GlassButton
                                type="submit"
                                variant="secondary"
                                size="md"
                                className="flex-1 md:flex-initial"
                            >
                                Filtrar
                            </GlassButton>
                            {(filtros.busca ||
                                filtros.ativo ||
                                filtros.fracionamento) && (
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
                        columns={baseColumns}
                        rows={unidades.data}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={<CubeIcon className="h-5 w-5" />}
                                title="Nenhuma unidade de medida encontrada"
                                description="Ajuste os filtros informados ou cadastre uma nova unidade para parametrizar o catálogo."
                                action={
                                    canManage ? (
                                        <GlassButton
                                            variant="primary"
                                            size="sm"
                                            onClick={openCreateModal}
                                        >
                                            <PlusIcon className="h-4 w-4" />
                                            <span>Cadastrar Unidade</span>
                                        </GlassButton>
                                    ) : undefined
                                }
                            />
                        }
                    />

                    <GlassPagination meta={unidades} />
                </GlassPanel>
            </AppLayout>

            {/* Create / Update Modal */}
            <GlassModal
                open={modalOpen}
                onClose={closeFormModal}
                size="md"
                title={
                    editingUnit
                        ? `Editar Unidade — ${editingUnit.sigla}`
                        : 'Nova Unidade de Medida'
                }
                description="Configure a sigla padronizada e defina se os produtos medidos nesta unidade aceitam quantidades decimais."
            >
                <form onSubmit={handleSaveUnit} className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <GlassField
                            id="unit-nome"
                            label="Nome da unidade"
                            error={form.errors.nome}
                            required
                            className="sm:col-span-2"
                        >
                            <GlassInput
                                id="unit-nome"
                                type="text"
                                required
                                maxLength={80}
                                placeholder="Ex.: Quilograma, Caixa, Par"
                                value={form.data.nome}
                                hasError={Boolean(form.errors.nome)}
                                onChange={(event) =>
                                    form.setData('nome', event.target.value)
                                }
                            />
                        </GlassField>

                        <GlassField
                            id="unit-sigla"
                            label="Sigla"
                            hint="Ex.: UN, KG, M, CX"
                            error={form.errors.sigla}
                            required
                        >
                            <GlassInput
                                id="unit-sigla"
                                type="text"
                                required
                                maxLength={16}
                                placeholder="UN"
                                value={form.data.sigla}
                                hasError={Boolean(form.errors.sigla)}
                                className="uppercase tabular-nums"
                                onChange={(event) =>
                                    form.setData(
                                        'sigla',
                                        event.target.value.toUpperCase(),
                                    )
                                }
                            />
                        </GlassField>
                    </div>

                    <div className="space-y-1.5">
                        <GlassSwitch
                            checked={form.data.permite_fracionamento}
                            onChange={handleFracionamentoChange}
                            label="Permite quantidades fracionadas"
                            description="Habilite para itens medidos por peso, metragem ou volume (ex.: 1,50 M ou 0,250 KG)."
                        />
                        {form.errors.permite_fracionamento && (
                            <p
                                role="alert"
                                className="text-xs font-medium text-rose-600 dark:text-rose-400"
                            >
                                {form.errors.permite_fracionamento}
                            </p>
                        )}
                    </div>

                    {form.data.permite_fracionamento && (
                        <GlassField
                            id="unit-casas-decimais"
                            label="Casas decimais permitidas"
                            hint={`Exemplo de exibição: ${formatQuantity(1.2345, form.data.casas_decimais, form.data.sigla.trim() || 'UN')}`}
                            error={form.errors.casas_decimais}
                            required
                        >
                            <GlassSelect
                                id="unit-casas-decimais"
                                value={String(form.data.casas_decimais)}
                                hasError={Boolean(form.errors.casas_decimais)}
                                onChange={(event) =>
                                    form.setData(
                                        'casas_decimais',
                                        Number(event.target.value),
                                    )
                                }
                            >
                                <option value="1">1 casa decimal (0,1)</option>
                                <option value="2">
                                    2 casas decimais (0,01)
                                </option>
                                <option value="3">
                                    3 casas decimais (0,001)
                                </option>
                                <option value="4">
                                    4 casas decimais (0,0001)
                                </option>
                            </GlassSelect>
                        </GlassField>
                    )}

                    <div className="space-y-1.5 pt-1">
                        <GlassSwitch
                            checked={form.data.ativo}
                            onChange={(checked) =>
                                form.setData('ativo', checked)
                            }
                            label="Unidade ativa para o catálogo"
                            description="Unidades inativas não aparecem como opção em novos produtos."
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
                                    : editingUnit
                                      ? 'Salvar Alterações'
                                      : 'Criar Unidade'}
                            </span>
                        </GlassButton>
                    </div>
                </form>
            </GlassModal>

            {/* Delete Confirmation Modal */}
            <GlassModal
                open={deletingUnit !== null}
                onClose={() => {
                    if (!isDeleting) {
                        setDeletingUnit(null);
                    }
                }}
                size="sm"
                title="Confirmar exclusão de unidade"
                description={
                    deletingUnit
                        ? `Deseja excluir a unidade ${deletingUnit.nome} (${deletingUnit.sigla})?`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isDeleting}
                            onClick={() => setDeletingUnit(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isDeleting}
                            onClick={confirmDeleteUnit}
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
                {deletingUnit && deletingUnit.produtos_count > 0 ? (
                    <div className="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs leading-relaxed text-amber-800 dark:text-amber-200">
                        Esta unidade está vinculada a{' '}
                        <strong>
                            {formatInteger(deletingUnit.produtos_count)}
                        </strong>{' '}
                        produto(s) do catálogo. Por proteção referencial
                        (RN-007), a exclusão física será impedida — edite o
                        cadastro e marque a unidade como inativa.
                    </div>
                ) : (
                    <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                        Unidades sem produtos vinculados podem ser excluídas
                        permanentemente. Caso deseje apenas ocultá-la de novos
                        cadastros, utilize a opção de inativação.
                    </p>
                )}
            </GlassModal>
        </>
    );
}
