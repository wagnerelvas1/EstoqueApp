import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import type { BadgeTone, GlassTableColumn } from '@/components/glass-ui';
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
    GlassTextarea,
} from '@/components/glass-ui';
import {
    AlertTriangleIcon,
    BuildingStoreIcon,
    CheckIcon,
    MapPinIcon,
    PencilIcon,
    PlusIcon,
    SearchIcon,
    StarIcon,
    TrashIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import { formatInteger } from '@/lib/formatters';
import {
    destroy as destroyLocal,
    index as locaisIndex,
    store as storeLocal,
    update as updateLocal,
} from '@/routes/locais-estoque';
import type { PaginatedData } from '@/types/pagination';

type LocalEstoqueRow = {
    id: number;
    nome: string;
    codigo: string;
    tipo: string;
    tipo_label: string;
    tipo_tone: BadgeTone;
    descricao: string | null;
    endereco: string | null;
    padrao: boolean;
    permite_saldo_negativo: boolean;
    ativo: boolean;
    saldos_count: number;
    movimentacoes_count: number;
    created_at: string | null;
};

type TipoLocalOption = {
    value: string;
    label: string;
    badge_tone: BadgeTone;
};

type LocaisEstoquePageProps = {
    locais: PaginatedData<LocalEstoqueRow>;
    filtros: {
        busca: string;
        tipo: string;
        ativo: string;
    };
    tiposDisponiveis: TipoLocalOption[];
    resumo: {
        total: number;
        ativos: number;
        inativos: number;
        permitem_saldo_negativo: number;
        padrao_nome: string | null;
        padrao_codigo: string | null;
    };
    canManage: boolean;
};

export default function LocaisEstoqueIndex({
    locais,
    filtros,
    tiposDisponiveis,
    resumo,
    canManage,
}: LocaisEstoquePageProps) {
    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [tipoFiltro, setTipoFiltro] = useState(filtros.tipo ?? '');
    const [ativoFiltro, setAtivoFiltro] = useState(filtros.ativo ?? '');

    const [modalOpen, setModalOpen] = useState(false);
    const [editingLocal, setEditingLocal] = useState<LocalEstoqueRow | null>(
        null,
    );
    const [deletingLocal, setDeletingLocal] = useState<LocalEstoqueRow | null>(
        null,
    );
    const [isDeleting, setIsDeleting] = useState(false);

    const form = useForm({
        nome: '',
        codigo: '',
        tipo: 'deposito',
        descricao: '',
        endereco: '',
        padrao: false,
        permite_saldo_negativo: false,
        ativo: true,
    });

    const isCurrentDefault = editingLocal?.padrao === true;

    function openCreateModal() {
        setEditingLocal(null);
        form.clearErrors();
        form.setData({
            nome: '',
            codigo: '',
            tipo: 'deposito',
            descricao: '',
            endereco: '',
            padrao: resumo.ativos === 0,
            permite_saldo_negativo: false,
            ativo: true,
        });
        setModalOpen(true);
    }

    function openEditModal(target: LocalEstoqueRow) {
        setEditingLocal(target);
        form.clearErrors();
        form.setData({
            nome: target.nome,
            codigo: target.codigo,
            tipo: target.tipo,
            descricao: target.descricao ?? '',
            endereco: target.endereco ?? '',
            padrao: target.padrao,
            permite_saldo_negativo: target.permite_saldo_negativo,
            ativo: target.ativo,
        });
        setModalOpen(true);
    }

    function closeFormModal() {
        if (form.processing) {
            return;
        }

        setModalOpen(false);
        setEditingLocal(null);
    }

    function handleFilterSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const query: Record<string, string> = {};
        if (busca.trim() !== '') {
            query.busca = busca.trim();
        }
        if (tipoFiltro !== '') {
            query.tipo = tipoFiltro;
        }
        if (ativoFiltro !== '') {
            query.ativo = ativoFiltro;
        }

        router.get(locaisIndex.url({ query }), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function clearFilters() {
        setBusca('');
        setTipoFiltro('');
        setAtivoFiltro('');

        router.get(locaisIndex.url(), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function handleAtivoToggle(checked: boolean) {
        form.setData({
            ...form.data,
            ativo: checked,
            padrao: checked ? form.data.padrao : false,
        });
    }

    function handleSaveLocal(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editingLocal) {
            form.patch(updateLocal.url(editingLocal.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setModalOpen(false);
                    setEditingLocal(null);
                },
            });
            return;
        }

        form.post(storeLocal.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                form.reset();
            },
        });
    }

    function promoteToDefault(row: LocalEstoqueRow) {
        router.patch(
            updateLocal.url(row.id),
            {
                nome: row.nome,
                codigo: row.codigo,
                tipo: row.tipo,
                descricao: row.descricao ?? '',
                endereco: row.endereco ?? '',
                padrao: true,
                permite_saldo_negativo: row.permite_saldo_negativo,
                ativo: true,
            },
            {
                preserveScroll: true,
            },
        );
    }

    function confirmDeleteLocal() {
        if (!deletingLocal) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyLocal.url(deletingLocal.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsDeleting(false);
                setDeletingLocal(null);
            },
        });
    }

    const baseColumns: GlassTableColumn<LocalEstoqueRow>[] = [
        {
            key: 'local',
            header: 'Local & Código',
            render: (row) => (
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-semibold text-slate-900 dark:text-slate-100">
                            {row.nome}
                        </span>
                        {row.padrao && (
                            <GlassBadge tone="accent">
                                <StarIcon className="h-3.5 w-3.5" />
                                <span>Padrão</span>
                            </GlassBadge>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span className="rounded-md bg-slate-900/5 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-700 tabular-nums dark:bg-white/8 dark:text-slate-300">
                            {row.codigo}
                        </span>
                        {row.endereco && (
                            <span className="truncate">{row.endereco}</span>
                        )}
                    </div>
                </div>
            ),
        },
        {
            key: 'tipo',
            header: 'Classificação',
            render: (row) => (
                <GlassBadge tone={row.tipo_tone} dot>
                    {row.tipo_label}
                </GlassBadge>
            ),
        },
        {
            key: 'politica',
            header: 'Saldo Negativo',
            render: (row) =>
                row.permite_saldo_negativo ? (
                    <GlassBadge tone="warning" dot>
                        Permitido
                    </GlassBadge>
                ) : (
                    <GlassBadge tone="neutral">Bloqueado</GlassBadge>
                ),
        },
        {
            key: 'status',
            header: 'Status',
            render: (row) =>
                row.ativo ? (
                    <GlassBadge tone="success" dot>
                        Ativo
                    </GlassBadge>
                ) : (
                    <GlassBadge tone="danger" dot>
                        Inativo
                    </GlassBadge>
                ),
        },
        {
            key: 'vinculos',
            header: 'Posições / Mov.',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="text-xs font-medium text-slate-600 dark:text-slate-300">
                    {formatInteger(row.saldos_count)} pos. ·{' '}
                    {formatInteger(row.movimentacoes_count)} mov.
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
                    {!row.padrao && row.ativo && (
                        <GlassButton
                            variant="ghost"
                            size="sm"
                            title="Promover este local como padrão do sistema"
                            onClick={() => promoteToDefault(row)}
                        >
                            <StarIcon className="h-3.5 w-3.5 text-sky-600 dark:text-sky-400" />
                            <span className="hidden xl:inline">
                                Tornar Padrão
                            </span>
                        </GlassButton>
                    )}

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
                        title="Excluir local de estoque"
                        onClick={() => setDeletingLocal(row)}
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
            <Head title="Locais de Estoque" />

            <AppLayout
                activeNav="locations"
                title="Locais de Estoque"
                subtitle="Gerencie depósitos, lojas, bancadas técnicas, almoxarifados e políticas de saldo por local."
                headerAction={
                    canManage ? (
                        <GlassButton
                            variant="primary"
                            size="md"
                            onClick={openCreateModal}
                        >
                            <PlusIcon className="h-4 w-4" />
                            <span>Novo Local</span>
                        </GlassButton>
                    ) : undefined
                }
            >
                {/* KPI Summary Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Local Padrão Vigente"
                        value={resumo.padrao_codigo ?? 'Não definido'}
                        detail={
                            resumo.padrao_nome ??
                            'O primeiro local ativo assumirá como padrão'
                        }
                        icon={<StarIcon className="h-5 w-5" />}
                        badge={{ label: 'Principal', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Total de Locais"
                        value={formatInteger(resumo.total)}
                        detail="Depósitos, lojas, vitrines, assistência e terceiros"
                        icon={<MapPinIcon className="h-5 w-5" />}
                    />
                    <GlassStatCard
                        label="Locais Ativos"
                        value={formatInteger(resumo.ativos)}
                        detail={`${formatInteger(resumo.inativos)} inativo(s) na base`}
                        icon={<CheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Operacional', tone: 'success' }}
                    />
                    <GlassStatCard
                        label="Saldo Negativo Liberado"
                        value={formatInteger(resumo.permitem_saldo_negativo)}
                        detail="Locais ativos autorizados a operar abaixo de zero"
                        icon={<AlertTriangleIcon className="h-5 w-5" />}
                        badge={{
                            label:
                                resumo.permitem_saldo_negativo > 0
                                    ? 'Flexível'
                                    : 'Estrito',
                            tone:
                                resumo.permitem_saldo_negativo > 0
                                    ? 'warning'
                                    : 'neutral',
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
                                placeholder="Buscar por nome, código ou endereço..."
                                aria-label="Buscar local de estoque"
                                icon={<SearchIcon className="h-4 w-4" />}
                            />
                        </div>

                        <div className="md:col-span-3">
                            <GlassSelect
                                aria-label="Filtrar por tipo de local"
                                value={tipoFiltro}
                                onChange={(event) =>
                                    setTipoFiltro(event.target.value)
                                }
                            >
                                <option value="">Todos os tipos</option>
                                {tiposDisponiveis.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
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
                                <option value="1">Somente ativos</option>
                                <option value="0">Somente inativos</option>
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
                                filtros.tipo ||
                                filtros.ativo) && (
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
                        rows={locais.data}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={<BuildingStoreIcon className="h-5 w-5" />}
                                title="Nenhum local de estoque encontrado"
                                description="Cadastre depósitos, lojas ou bancadas técnicas para controlar saldos independentes por endereço."
                                action={
                                    canManage ? (
                                        <GlassButton
                                            variant="primary"
                                            size="sm"
                                            onClick={openCreateModal}
                                        >
                                            <PlusIcon className="h-4 w-4" />
                                            <span>Cadastrar Local</span>
                                        </GlassButton>
                                    ) : undefined
                                }
                            />
                        }
                    />

                    <GlassPagination meta={locais} />
                </GlassPanel>
            </AppLayout>

            {/* Create / Edit Modal */}
            <GlassModal
                open={modalOpen}
                onClose={closeFormModal}
                size="lg"
                title={
                    editingLocal
                        ? `Editar Local — ${editingLocal.codigo}`
                        : 'Novo Local de Estoque'
                }
                description="Configure identificação, natureza operacional, endereço e políticas de governança de saldo."
            >
                <form onSubmit={handleSaveLocal} className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <GlassField
                            id="local-nome"
                            label="Nome do local"
                            error={form.errors.nome}
                            required
                            className="sm:col-span-2"
                        >
                            <GlassInput
                                id="local-nome"
                                type="text"
                                required
                                maxLength={120}
                                placeholder="Ex.: Depósito Central, Loja Matriz, Bancada 02"
                                value={form.data.nome}
                                hasError={Boolean(form.errors.nome)}
                                onChange={(event) =>
                                    form.setData('nome', event.target.value)
                                }
                            />
                        </GlassField>

                        <GlassField
                            id="local-codigo"
                            label="Código único"
                            hint="Ex.: DEP-01, LOJA-01"
                            error={form.errors.codigo}
                            required
                        >
                            <GlassInput
                                id="local-codigo"
                                type="text"
                                required
                                maxLength={40}
                                placeholder="DEP-01"
                                value={form.data.codigo}
                                hasError={Boolean(form.errors.codigo)}
                                className="font-mono uppercase tabular-nums"
                                onChange={(event) =>
                                    form.setData(
                                        'codigo',
                                        event.target.value.toUpperCase(),
                                    )
                                }
                            />
                        </GlassField>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <GlassField
                            id="local-tipo"
                            label="Tipo de local"
                            error={form.errors.tipo}
                            required
                        >
                            <GlassSelect
                                id="local-tipo"
                                value={form.data.tipo}
                                hasError={Boolean(form.errors.tipo)}
                                onChange={(event) =>
                                    form.setData('tipo', event.target.value)
                                }
                            >
                                {tiposDisponiveis.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </GlassSelect>
                        </GlassField>

                        <GlassField
                            id="local-endereco"
                            label="Endereço / Setor físico (opcional)"
                            error={form.errors.endereco}
                        >
                            <GlassInput
                                id="local-endereco"
                                type="text"
                                maxLength={255}
                                placeholder="Ex.: Galpão B · Docas 01 a 04"
                                value={form.data.endereco}
                                hasError={Boolean(form.errors.endereco)}
                                onChange={(event) =>
                                    form.setData('endereco', event.target.value)
                                }
                            />
                        </GlassField>
                    </div>

                    <GlassField
                        id="local-descricao"
                        label="Descrição operacional (opcional)"
                        error={form.errors.descricao}
                    >
                        <GlassTextarea
                            id="local-descricao"
                            maxLength={1000}
                            placeholder="Finalidade deste local, regras internas de recebimento ou expedição..."
                            value={form.data.descricao}
                            hasError={Boolean(form.errors.descricao)}
                            onChange={(event) =>
                                form.setData('descricao', event.target.value)
                            }
                        />
                    </GlassField>

                    <div className="space-y-2.5 pt-1">
                        <div className="space-y-1.5">
                            <GlassSwitch
                                checked={form.data.padrao}
                                disabled={!form.data.ativo || isCurrentDefault}
                                onChange={(checked) =>
                                    form.setData('padrao', checked)
                                }
                                label="Definir como local padrão do sistema"
                                description={
                                    isCurrentDefault
                                        ? 'Este já é o local padrão vigente. Para substituí-lo, promova outro local ativo.'
                                        : 'Ao marcar, o local padrão anterior deixará de ser padrão na mesma transação.'
                                }
                            />
                            {form.errors.padrao && (
                                <p
                                    role="alert"
                                    className="text-xs font-medium text-rose-600 dark:text-rose-400"
                                >
                                    {form.errors.padrao}
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <GlassSwitch
                                checked={form.data.permite_saldo_negativo}
                                onChange={(checked) =>
                                    form.setData(
                                        'permite_saldo_negativo',
                                        checked,
                                    )
                                }
                                label="Permitir saldo disponível negativo neste local"
                                description="Quando desativado, saídas acima do saldo disponível serão bloqueadas automaticamente."
                            />
                            {form.errors.permite_saldo_negativo && (
                                <p
                                    role="alert"
                                    className="text-xs font-medium text-rose-600 dark:text-rose-400"
                                >
                                    {form.errors.permite_saldo_negativo}
                                </p>
                            )}
                        </div>

                        <div className="space-y-1.5">
                            <GlassSwitch
                                checked={form.data.ativo}
                                disabled={isCurrentDefault}
                                onChange={handleAtivoToggle}
                                label="Local ativo para movimentações"
                                description={
                                    isCurrentDefault
                                        ? 'Promova outro local ativo como padrão antes de inativar este local.'
                                        : 'Locais inativos bloqueiam novas entradas, saídas e transferências.'
                                }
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
                                    : editingLocal
                                      ? 'Salvar Alterações'
                                      : 'Criar Local'}
                            </span>
                        </GlassButton>
                    </div>
                </form>
            </GlassModal>

            {/* Delete Confirmation Modal */}
            <GlassModal
                open={deletingLocal !== null}
                onClose={() => {
                    if (!isDeleting) {
                        setDeletingLocal(null);
                    }
                }}
                size="sm"
                title="Confirmar exclusão de local"
                description={
                    deletingLocal
                        ? `Deseja remover o local ${deletingLocal.nome} (${deletingLocal.codigo})?`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isDeleting}
                            onClick={() => setDeletingLocal(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isDeleting}
                            onClick={confirmDeleteLocal}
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
                {deletingLocal &&
                (deletingLocal.saldos_count > 0 ||
                    deletingLocal.movimentacoes_count > 0) ? (
                    <div className="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs leading-relaxed text-amber-800 dark:text-amber-200">
                        Este local possui{' '}
                        <strong>
                            {formatInteger(deletingLocal.saldos_count)}
                        </strong>{' '}
                        posição(ões) de saldo e{' '}
                        <strong>
                            {formatInteger(deletingLocal.movimentacoes_count)}
                        </strong>{' '}
                        movimentação(ões) registrada(s). Por proteção
                        referencial (RN-007), a exclusão física será bloqueada —
                        utilize a edição para inativar o local.
                    </div>
                ) : deletingLocal?.padrao && resumo.ativos > 1 ? (
                    <div className="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs leading-relaxed text-amber-800 dark:text-amber-200">
                        Este é o local <strong>Padrão</strong> vigente e existem
                        outros locais ativos. Promova outro local ativo como
                        padrão antes de removê-lo.
                    </div>
                ) : (
                    <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                        Locais sem posições de saldo nem histórico de
                        movimentações podem ser removidos definitivamente.
                    </p>
                )}
            </GlassModal>
        </>
    );
}
