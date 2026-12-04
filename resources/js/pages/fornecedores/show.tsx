import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { FornecedorRecord } from '@/components/fornecedor-form-modal';
import { FornecedorFormModal } from '@/components/fornecedor-form-modal';
import type { GlassTableColumn } from '@/components/glass-ui';
import {
    GlassBadge,
    GlassButton,
    GlassEmptyState,
    GlassModal,
    GlassPanel,
    GlassStatCard,
    GlassTable,
} from '@/components/glass-ui';
import {
    ArchiveBoxIcon,
    ArrowLeftIcon,
    ArrowsRightLeftIcon,
    BuildingStoreIcon,
    CheckIcon,
    CubeIcon,
    EyeIcon,
    PencilIcon,
    RotateCcwIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import {
    formatCurrencyBRL,
    formatDateTimePtBr,
    formatDocument,
    formatInteger,
    formatQuantity,
    formatUnitCostBRL,
} from '@/lib/formatters';
import {
    destroy as destroyFornecedor,
    index as fornecedoresIndex,
    restore as restoreFornecedor,
} from '@/routes/fornecedores';
import {
    create as createProduto,
    show as showProduto,
} from '@/routes/produtos';

type LinkedProdutoRow = {
    id: number;
    nome: string;
    sku: string;
    tipo: string;
    tipo_label: string;
    categoria_nome: string | null;
    unidade_sigla: string;
    casas_decimais: number;
    preco_custo: string;
    preco_venda: string | null;
    quantidade_fisica: string;
    quantidade_disponivel: string;
    ativo: boolean;
    arquivado: boolean;
};

type FornecedorShowPageProps = {
    fornecedor: FornecedorRecord;
    produtos: LinkedProdutoRow[];
    resumoProdutos: {
        total: number;
        ativos: number;
        arquivados: number;
    };
    canManage: boolean;
};

export default function FornecedorShow({
    fornecedor,
    produtos,
    resumoProdutos,
    canManage,
}: FornecedorShowPageProps) {
    const [editOpen, setEditOpen] = useState(false);
    const [archiveModalOpen, setArchiveModalOpen] = useState(false);
    const [isProcessing, setIsProcessing] = useState(false);

    function handleArchive() {
        setIsProcessing(true);
        router.delete(destroyFornecedor.url(fornecedor.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsProcessing(false);
                setArchiveModalOpen(false);
            },
        });
    }

    function handleRestore() {
        setIsProcessing(true);
        router.post(
            restoreFornecedor.url(fornecedor.id),
            { confirmacao: true },
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsProcessing(false);
                },
            },
        );
    }

    const columns: GlassTableColumn<LinkedProdutoRow>[] = [
        {
            key: 'produto',
            header: 'Produto & SKU',
            render: (row) => (
                <div className="space-y-1">
                    <Link
                        href={showProduto.url(row.id)}
                        prefetch
                        className="font-semibold text-slate-900 transition-colors hover:text-sky-600 dark:text-slate-100 dark:hover:text-sky-400"
                    >
                        {row.nome}
                    </Link>
                    <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span className="rounded-md bg-slate-900/5 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-700 tabular-nums dark:bg-white/8 dark:text-slate-300">
                            {row.sku}
                        </span>
                        <span>{row.tipo_label}</span>
                        {row.categoria_nome && (
                            <span>· {row.categoria_nome}</span>
                        )}
                    </div>
                </div>
            ),
        },
        {
            key: 'custo',
            header: 'Custo / Venda',
            align: 'right',
            tabular: true,
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="font-medium text-slate-800 dark:text-slate-100">
                        {formatUnitCostBRL(row.preco_custo)}
                    </p>
                    <p className="text-slate-500 dark:text-slate-400">
                        {row.preco_venda !== null
                            ? `Venda: ${formatCurrencyBRL(row.preco_venda)}`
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
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="font-semibold text-slate-900 dark:text-slate-100">
                        {formatQuantity(
                            row.quantidade_disponivel,
                            row.casas_decimais,
                            row.unidade_sigla,
                        )}
                    </p>
                    <p className="text-slate-500 dark:text-slate-400">
                        Físico:{' '}
                        {formatQuantity(
                            row.quantidade_fisica,
                            row.casas_decimais,
                            row.unidade_sigla,
                        )}
                    </p>
                </div>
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
            header: 'Ficha',
            align: 'right',
            render: (row) => (
                <Link href={showProduto.url(row.id)} prefetch>
                    <GlassButton variant="ghost" size="sm">
                        <EyeIcon className="h-3.5 w-3.5" />
                        <span>Ficha 360º</span>
                    </GlassButton>
                </Link>
            ),
        },
    ];

    return (
        <>
            <Head title={`Fornecedor · ${fornecedor.nome}`} />

            <AppLayout
                activeNav="suppliers"
                title={fornecedor.nome}
                subtitle={
                    fornecedor.nome_fantasia
                        ? `Nome fantasia: ${fornecedor.nome_fantasia}`
                        : 'Ficha cadastral e produtos vinculados como fornecedor padrão.'
                }
                headerAction={
                    <div className="flex flex-wrap items-center gap-2">
                        <Link href={fornecedoresIndex.url()} prefetch>
                            <GlassButton variant="secondary" size="sm">
                                <ArrowLeftIcon className="h-4 w-4" />
                                <span>Voltar</span>
                            </GlassButton>
                        </Link>

                        {canManage && !fornecedor.arquivado && (
                            <>
                                <GlassButton
                                    variant="primary"
                                    size="sm"
                                    onClick={() => setEditOpen(true)}
                                >
                                    <PencilIcon className="h-3.5 w-3.5" />
                                    <span>Editar</span>
                                </GlassButton>

                                <GlassButton
                                    variant="danger"
                                    size="sm"
                                    onClick={() => setArchiveModalOpen(true)}
                                >
                                    <ArchiveBoxIcon className="h-3.5 w-3.5" />
                                    <span>Arquivar</span>
                                </GlassButton>
                            </>
                        )}

                        {canManage && fornecedor.arquivado && (
                            <GlassButton
                                variant="primary"
                                size="sm"
                                disabled={isProcessing}
                                onClick={handleRestore}
                            >
                                <RotateCcwIcon className="h-3.5 w-3.5" />
                                <span>
                                    {isProcessing
                                        ? 'Restaurando...'
                                        : 'Restaurar Fornecedor'}
                                </span>
                            </GlassButton>
                        )}
                    </div>
                }
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Situação Cadastral"
                        value={
                            fornecedor.arquivado
                                ? 'Arquivado'
                                : fornecedor.ativo
                                  ? 'Ativo'
                                  : 'Inativo'
                        }
                        detail={
                            fornecedor.arquivado && fornecedor.deleted_at
                                ? `Arquivado em ${formatDateTimePtBr(fornecedor.deleted_at)}`
                                : `Atualizado em ${formatDateTimePtBr(fornecedor.updated_at)}`
                        }
                        icon={<BuildingStoreIcon className="h-5 w-5" />}
                        badge={{
                            label: fornecedor.arquivado
                                ? 'Soft Delete'
                                : fornecedor.ativo
                                  ? 'Operacional'
                                  : 'Suspenso',
                            tone: fornecedor.arquivado
                                ? 'warning'
                                : fornecedor.ativo
                                  ? 'success'
                                  : 'danger',
                        }}
                    />
                    <GlassStatCard
                        label="Produtos Vinculados"
                        value={formatInteger(resumoProdutos.total)}
                        detail="Itens onde atua como fornecedor padrão"
                        icon={<CubeIcon className="h-5 w-5" />}
                    />
                    <GlassStatCard
                        label="Produtos Ativos"
                        value={formatInteger(resumoProdutos.ativos)}
                        detail={`${formatInteger(resumoProdutos.arquivados)} item(ns) arquivado(s)`}
                        icon={<CheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Catálogo', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Movimentações"
                        value={formatInteger(fornecedor.movimentacoes_count)}
                        detail="Entradas e registros vinculados ao fornecedor"
                        icon={<ArrowsRightLeftIcon className="h-5 w-5" />}
                    />
                </div>

                {/* Commercial & Address Profile */}
                <GlassPanel padding="lg" className="space-y-6">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-900/6 pb-4 dark:border-white/8">
                        <div>
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                Dados Comerciais e Endereço
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Identificação fiscal, contatos operacionais e
                                localização cadastrada.
                            </p>
                        </div>
                        <span className="font-mono text-xs text-slate-500 tabular-nums dark:text-slate-400">
                            ID #{fornecedor.id}
                        </span>
                    </div>

                    <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="glass-subtle rounded-2xl p-4">
                            <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                Documento (CNPJ / CPF / Tax ID)
                            </dt>
                            <dd className="mt-1 font-mono text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">
                                {formatDocument(fornecedor.documento)}
                            </dd>
                        </div>

                        <div className="glass-subtle rounded-2xl p-4">
                            <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                Inscrição Estadual
                            </dt>
                            <dd className="mt-1 text-sm font-medium text-slate-900 dark:text-slate-100">
                                {fornecedor.inscricao_estadual ?? '—'}
                            </dd>
                        </div>

                        <div className="glass-subtle rounded-2xl p-4">
                            <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                Contato Comercial
                            </dt>
                            <dd className="mt-1 text-sm font-medium text-slate-900 dark:text-slate-100">
                                {fornecedor.contato_nome ?? '—'}
                            </dd>
                            <dd className="text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                {fornecedor.telefone ?? 'Sem telefone'}
                            </dd>
                        </div>

                        <div className="glass-subtle rounded-2xl p-4">
                            <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                E-mail
                            </dt>
                            <dd className="mt-1 truncate text-sm font-medium text-slate-900 dark:text-slate-100">
                                {fornecedor.email ?? '—'}
                            </dd>
                        </div>
                    </dl>

                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div className="glass-subtle rounded-2xl p-4">
                            <p className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                Endereço Completo
                            </p>
                            <p className="mt-1.5 text-sm text-slate-800 dark:text-slate-200">
                                {fornecedor.endereco ??
                                    'Logradouro não informado'}
                            </p>
                            <p className="mt-0.5 text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                {[
                                    fornecedor.cidade,
                                    fornecedor.estado,
                                    fornecedor.cep
                                        ? `CEP ${fornecedor.cep}`
                                        : null,
                                ]
                                    .filter(Boolean)
                                    .join(' · ') ||
                                    'Cidade, UF e CEP não informados'}
                            </p>
                        </div>

                        <div className="glass-subtle rounded-2xl p-4">
                            <p className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                Observações Comerciais
                            </p>
                            <p className="mt-1.5 text-sm whitespace-pre-line text-slate-700 dark:text-slate-300">
                                {fornecedor.observacoes ??
                                    'Nenhuma observação comercial registrada.'}
                            </p>
                        </div>
                    </div>
                </GlassPanel>

                {/* Linked Products Table */}
                <GlassPanel padding="lg" className="space-y-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                Produtos com este Fornecedor Padrão
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Itens do catálogo que referenciam este parceiro
                                como origem principal de reposição.
                            </p>
                        </div>

                        {canManage && !fornecedor.arquivado && (
                            <Link
                                href={createProduto.url({
                                    query: {
                                        fornecedor_padrao_id: String(
                                            fornecedor.id,
                                        ),
                                    },
                                })}
                            >
                                <GlassButton variant="secondary" size="sm">
                                    <CubeIcon className="h-3.5 w-3.5" />
                                    <span>Novo Produto deste Fornecedor</span>
                                </GlassButton>
                            </Link>
                        )}
                    </div>

                    <GlassTable
                        columns={columns}
                        rows={produtos}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={<CubeIcon className="h-5 w-5" />}
                                title="Nenhum produto vinculado como padrão"
                                description="Ao cadastrar ou editar um produto no catálogo, selecione este fornecedor como padrão para listá-lo aqui."
                            />
                        }
                    />
                </GlassPanel>
            </AppLayout>

            <FornecedorFormModal
                open={editOpen}
                editing={fornecedor}
                onClose={() => setEditOpen(false)}
            />

            <GlassModal
                open={archiveModalOpen}
                onClose={() => {
                    if (!isProcessing) {
                        setArchiveModalOpen(false);
                    }
                }}
                size="sm"
                title="Arquivar fornecedor"
                description={`Deseja arquivar ${fornecedor.nome}?`}
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isProcessing}
                            onClick={() => setArchiveModalOpen(false)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isProcessing}
                            onClick={handleArchive}
                        >
                            <span>
                                {isProcessing
                                    ? 'Arquivando...'
                                    : 'Confirmar Arquivamento'}
                            </span>
                        </GlassButton>
                    </>
                }
            >
                <p className="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    O histórico de produtos e movimentações permanece preservado
                    e o cadastro poderá ser restaurado posteriormente.
                </p>
            </GlassModal>
        </>
    );
}
