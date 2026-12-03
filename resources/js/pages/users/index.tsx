import { Head, router, useForm, usePage } from '@inertiajs/react';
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
} from '@/components/glass-ui';
import {
    AlertTriangleIcon,
    CheckIcon,
    PencilIcon,
    PlusIcon,
    SearchIcon,
    ShieldCheckIcon,
    TrashIcon,
    UsersIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import { formatDatePtBr, formatInteger } from '@/lib/formatters';
import {
    destroy as destroyUser,
    index as usersIndex,
    store as storeUser,
    update as updateUser,
} from '@/routes/users';
import type { PerfilUsuarioValue } from '@/types/auth';
import type { PaginatedData } from '@/types/pagination';

type UserRow = {
    id: number;
    name: string;
    email: string;
    perfil: PerfilUsuarioValue;
    perfil_label: string;
    perfil_tone: BadgeTone;
    ativo: boolean;
    movimentacoes_estoque_count: number;
    created_at: string | null;
};

type PerfilOption = {
    value: PerfilUsuarioValue;
    label: string;
    descricao: string;
    badge_tone: BadgeTone;
};

type UsersPageProps = {
    usuarios: PaginatedData<UserRow>;
    filtros: {
        busca: string;
        perfil: string;
        ativo: string;
    };
    perfisDisponiveis: PerfilOption[];
    resumo: {
        total: number;
        ativos: number;
        inativos: number;
        admins: number;
    };
};

export default function UsersIndex({
    usuarios,
    filtros,
    perfisDisponiveis,
    resumo,
}: UsersPageProps) {
    const { auth } = usePage().props;
    const currentUserId = auth.user?.id ?? null;

    const [busca, setBusca] = useState(filtros.busca ?? '');
    const [perfilFiltro, setPerfilFiltro] = useState(filtros.perfil ?? '');
    const [ativoFiltro, setAtivoFiltro] = useState(filtros.ativo ?? '');

    const [modalOpen, setModalOpen] = useState(false);
    const [editingUser, setEditingUser] = useState<UserRow | null>(null);
    const [deletingUser, setDeletingUser] = useState<UserRow | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        perfil: 'operador' as PerfilUsuarioValue,
        ativo: true,
    });

    const isEditingSelf =
        editingUser !== null && editingUser.id === currentUserId;

    const selectedPerfilMeta = perfisDisponiveis.find(
        (item) => item.value === form.data.perfil,
    );

    function openCreateModal() {
        setEditingUser(null);
        form.clearErrors();
        form.setData({
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            perfil: 'operador',
            ativo: true,
        });
        setModalOpen(true);
    }

    function openEditModal(target: UserRow) {
        setEditingUser(target);
        form.clearErrors();
        form.setData({
            name: target.name,
            email: target.email,
            password: '',
            password_confirmation: '',
            perfil: target.perfil,
            ativo: target.ativo,
        });
        setModalOpen(true);
    }

    function closeFormModal() {
        if (form.processing) {
            return;
        }
        setModalOpen(false);
        setEditingUser(null);
    }

    function handleFilterSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const query: Record<string, string> = {};
        if (busca.trim() !== '') {
            query.busca = busca.trim();
        }
        if (perfilFiltro !== '') {
            query.perfil = perfilFiltro;
        }
        if (ativoFiltro !== '') {
            query.ativo = ativoFiltro;
        }

        router.get(usersIndex.url({ query }), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function clearFilters() {
        setBusca('');
        setPerfilFiltro('');
        setAtivoFiltro('');

        router.get(usersIndex.url(), undefined, {
            preserveState: true,
            preserveScroll: true,
        });
    }

    function handleSaveUser(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (editingUser) {
            form.patch(updateUser.url(editingUser.id), {
                preserveScroll: true,
                onSuccess: () => {
                    setModalOpen(false);
                    setEditingUser(null);
                },
            });
            return;
        }

        form.post(storeUser.url(), {
            preserveScroll: true,
            onSuccess: () => {
                setModalOpen(false);
                form.reset();
            },
        });
    }

    function confirmDeleteUser() {
        if (!deletingUser) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyUser.url(deletingUser.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsDeleting(false);
                setDeletingUser(null);
            },
        });
    }

    const columns: ReadonlyArray<GlassTableColumn<UserRow>> = [
        {
            key: 'operador',
            header: 'Operador',
            render: (row) => (
                <div className="space-y-0.5">
                    <div className="flex items-center gap-2">
                        <span className="font-medium text-slate-900 dark:text-slate-100">
                            {row.name}
                        </span>
                        {row.id === currentUserId && (
                            <GlassBadge tone="accent">Você</GlassBadge>
                        )}
                    </div>
                    <p className="text-xs text-slate-500 dark:text-slate-400">
                        {row.email}
                    </p>
                </div>
            ),
        },
        {
            key: 'perfil',
            header: 'Perfil de Acesso',
            render: (row) => (
                <GlassBadge tone={row.perfil_tone} dot>
                    {row.perfil_label}
                </GlassBadge>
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
            key: 'movimentacoes',
            header: 'Movimentações',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="font-medium text-slate-700 dark:text-slate-200">
                    {formatInteger(row.movimentacoes_estoque_count)}
                </span>
            ),
        },
        {
            key: 'cadastro',
            header: 'Cadastrado em',
            tabular: true,
            render: (row) => (
                <span className="text-xs text-slate-500 dark:text-slate-400">
                    {formatDatePtBr(row.created_at)}
                </span>
            ),
        },
        {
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
                        disabled={row.id === currentUserId}
                        title={
                            row.id === currentUserId
                                ? 'Você não pode excluir sua própria conta'
                                : 'Excluir usuário'
                        }
                        onClick={() => setDeletingUser(row)}
                        className="text-rose-600 hover:bg-rose-500/10 hover:text-rose-700 dark:text-rose-400 dark:hover:bg-rose-400/15 dark:hover:text-rose-300"
                    >
                        <TrashIcon className="h-3.5 w-3.5" />
                    </GlassButton>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Usuários e Permissões" />

            <AppLayout
                activeNav="users"
                title="Usuários e Permissões"
                subtitle="Gerencie operadores, níveis de acesso e rastreabilidade de auditoria do estoque."
                headerAction={
                    <GlassButton
                        variant="primary"
                        size="md"
                        onClick={openCreateModal}
                    >
                        <PlusIcon className="h-4 w-4" />
                        <span>Novo Usuário</span>
                    </GlassButton>
                }
            >
                {/* KPI Summary Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Total de Contas"
                        value={formatInteger(resumo.total)}
                        detail="Operadores, gestores e administradores"
                        icon={<UsersIcon className="h-5 w-5" />}
                    />
                    <GlassStatCard
                        label="Contas Ativas"
                        value={formatInteger(resumo.ativos)}
                        detail="Habilitadas para operar na plataforma"
                        icon={<CheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Operacional', tone: 'success' }}
                    />
                    <GlassStatCard
                        label="Administradores"
                        value={formatInteger(resumo.admins)}
                        detail="Acesso irrestrito e governança"
                        icon={<ShieldCheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Admin', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Contas Inativas"
                        value={formatInteger(resumo.inativos)}
                        detail="Acesso suspenso com histórico preservado"
                        icon={<AlertTriangleIcon className="h-5 w-5" />}
                        badge={{
                            label:
                                resumo.inativos > 0 ? 'Bloqueados' : 'Nenhum',
                            tone: resumo.inativos > 0 ? 'warning' : 'neutral',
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
                                placeholder="Buscar por nome ou e-mail..."
                                aria-label="Buscar usuário por nome ou e-mail"
                                icon={<SearchIcon className="h-4 w-4" />}
                            />
                        </div>

                        <div className="md:col-span-3">
                            <GlassSelect
                                aria-label="Filtrar por perfil"
                                value={perfilFiltro}
                                onChange={(event) =>
                                    setPerfilFiltro(event.target.value)
                                }
                            >
                                <option value="">Todos os perfis</option>
                                {perfisDisponiveis.map((option) => (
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
                                filtros.perfil ||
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
                        columns={columns}
                        rows={usuarios.data}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={<UsersIcon className="h-5 w-5" />}
                                title="Nenhum usuário encontrado"
                                description="Ajuste os filtros aplicados ou cadastre um novo operador para conceder acesso ao sistema."
                                action={
                                    <GlassButton
                                        variant="primary"
                                        size="sm"
                                        onClick={openCreateModal}
                                    >
                                        <PlusIcon className="h-4 w-4" />
                                        <span>Cadastrar Operador</span>
                                    </GlassButton>
                                }
                            />
                        }
                    />

                    <GlassPagination meta={usuarios} />
                </GlassPanel>
            </AppLayout>

            {/* Create / Update User Modal */}
            <GlassModal
                open={modalOpen}
                onClose={closeFormModal}
                size="lg"
                title={
                    editingUser
                        ? `Editar Usuário — ${editingUser.name}`
                        : 'Novo Usuário'
                }
                description="Defina os dados de identificação, nível de permissão e status operacional da conta."
            >
                <form onSubmit={handleSaveUser} className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <GlassField
                            id="user-name"
                            label="Nome completo"
                            error={form.errors.name}
                            required
                        >
                            <GlassInput
                                id="user-name"
                                type="text"
                                required
                                placeholder="Ex.: Mariana Souza"
                                value={form.data.name}
                                hasError={Boolean(form.errors.name)}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                            />
                        </GlassField>

                        <GlassField
                            id="user-email"
                            label="E-mail de acesso"
                            error={form.errors.email}
                            required
                        >
                            <GlassInput
                                id="user-email"
                                type="email"
                                required
                                placeholder="mariana@empresa.com.br"
                                value={form.data.email}
                                hasError={Boolean(form.errors.email)}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                            />
                        </GlassField>
                    </div>

                    <GlassField
                        id="user-perfil"
                        label="Perfil de permissão"
                        hint={
                            isEditingSelf
                                ? 'Seu próprio perfil de administrador é mantido protegido.'
                                : selectedPerfilMeta?.descricao
                        }
                        error={form.errors.perfil}
                        required
                    >
                        <GlassSelect
                            id="user-perfil"
                            disabled={isEditingSelf}
                            value={form.data.perfil}
                            hasError={Boolean(form.errors.perfil)}
                            onChange={(event) =>
                                form.setData(
                                    'perfil',
                                    event.target.value as PerfilUsuarioValue,
                                )
                            }
                        >
                            {perfisDisponiveis.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </GlassSelect>
                    </GlassField>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <GlassField
                            id="user-password"
                            label={
                                editingUser
                                    ? 'Nova senha (opcional)'
                                    : 'Senha inicial'
                            }
                            hint={
                                editingUser
                                    ? 'Deixe em branco para manter a senha atual.'
                                    : 'Mínimo de 8 caracteres.'
                            }
                            error={form.errors.password}
                            required={!editingUser}
                        >
                            <GlassInput
                                id="user-password"
                                type="password"
                                autoComplete="new-password"
                                required={!editingUser}
                                value={form.data.password}
                                hasError={Boolean(form.errors.password)}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                            />
                        </GlassField>

                        <GlassField
                            id="user-password-confirmation"
                            label="Confirmar senha"
                            required={
                                !editingUser || form.data.password.length > 0
                            }
                        >
                            <GlassInput
                                id="user-password-confirmation"
                                type="password"
                                autoComplete="new-password"
                                required={
                                    !editingUser ||
                                    form.data.password.length > 0
                                }
                                value={form.data.password_confirmation}
                                onChange={(event) =>
                                    form.setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                            />
                        </GlassField>
                    </div>

                    <div className="space-y-1.5 pt-1">
                        <GlassSwitch
                            checked={form.data.ativo}
                            disabled={isEditingSelf}
                            onChange={(checked) =>
                                form.setData('ativo', checked)
                            }
                            label="Conta ativa para acesso ao sistema"
                            description={
                                isEditingSelf
                                    ? 'Você não pode inativar a sua própria conta.'
                                    : 'Ao desativar, sessões abertas são encerradas imediatamente.'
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
                                    : editingUser
                                      ? 'Salvar Alterações'
                                      : 'Criar Usuário'}
                            </span>
                        </GlassButton>
                    </div>
                </form>
            </GlassModal>

            {/* Delete Confirmation Modal */}
            <GlassModal
                open={deletingUser !== null}
                onClose={() => {
                    if (!isDeleting) {
                        setDeletingUser(null);
                    }
                }}
                size="sm"
                title="Confirmar exclusão de usuário"
                description={
                    deletingUser
                        ? `Deseja remover permanentemente o cadastro de ${deletingUser.name}?`
                        : undefined
                }
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isDeleting}
                            onClick={() => setDeletingUser(null)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isDeleting}
                            onClick={confirmDeleteUser}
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
                {deletingUser &&
                deletingUser.movimentacoes_estoque_count > 0 ? (
                    <div className="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs leading-relaxed text-amber-800 dark:text-amber-200">
                        Este usuário possui{' '}
                        <strong>
                            {formatInteger(
                                deletingUser.movimentacoes_estoque_count,
                            )}
                        </strong>{' '}
                        movimentação(ões) histórica(s) vinculada(s). Por
                        integridade referencial (RN-007), a exclusão física será
                        bloqueada — utilize a edição para inativar a conta.
                    </div>
                ) : (
                    <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                        Contas sem histórico de movimentações podem ser
                        removidas definitivamente. Caso prefira apenas suspender
                        o acesso temporariamente, edite o usuário e desmarque a
                        opção de conta ativa.
                    </p>
                )}
            </GlassModal>
        </>
    );
}
