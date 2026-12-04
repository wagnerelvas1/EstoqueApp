import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { BadgeTone, GlassTableColumn } from '@/components/glass-ui';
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
    AlertTriangleIcon,
    ArchiveBoxIcon,
    ArrowLeftIcon,
    ArrowsRightLeftIcon,
    BarcodeIcon,
    CheckIcon,
    CopyIcon,
    CubeIcon,
    LayersIcon,
    MapPinIcon,
    PencilIcon,
    RotateCcwIcon,
    ScaleIcon,
    StarIcon,
    TagIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import {
    formatCurrencyBRL,
    formatDateTimePtBr,
    formatInteger,
    formatPercentage,
    formatQuantity,
    formatUnitCostBRL,
} from '@/lib/formatters';
import { show as showFornecedor } from '@/routes/fornecedores';
import {
    destroy as destroyProduto,
    edit as editProduto,
    index as produtosIndex,
    restore as restoreProduto,
} from '@/routes/produtos';

type ProdutoFichaDetail = {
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
    descricao: string | null;
    categoria: {
        id: number;
        nome: string;
        caminho_completo: string;
    } | null;
    unidade_medida: {
        id: number;
        nome: string;
        sigla: string;
        permite_fracionamento: boolean;
        casas_decimais: number;
    };
    fornecedor_padrao: {
        id: number;
        nome: string;
        nome_fantasia: string | null;
        documento: string | null;
        arquivado: boolean;
    } | null;
    preco_custo: string;
    preco_venda: string | null;
    lucro_unitario: string | null;
    margem_venda_percentual: number | null;
    markup_custo_percentual: number | null;
    estoque_minimo: string;
    estoque_maximo: string | null;
    controla_estoque: boolean;
    exige_numero_serie: boolean;
    atributos: Array<{ chave: string; valor: string }>;
    ativo: boolean;
    arquivado: boolean;
    deleted_at: string | null;
    movimentacoes_count: number;
    created_at: string | null;
    updated_at: string | null;
};

type SaldoLocalRow = {
    id: number;
    local_id: number;
    local_nome: string;
    local_codigo: string;
    local_tipo_label: string;
    local_tipo_tone: BadgeTone;
    local_padrao: boolean;
    local_ativo: boolean;
    localizacao_interna: string | null;
    quantidade: string;
    quantidade_reservada: string;
    quantidade_disponivel: string;
    custo_medio: string;
    estoque_minimo_local: string | null;
    estoque_minimo_efetivo: string;
    abaixo_minimo: boolean;
    ultima_movimentacao_em: string | null;
};

type MovimentacaoRecenteRow = {
    id: number;
    codigo_operacao: string | null;
    tipo: string;
    tipo_label: string;
    quantidade: string;
    saldo_resultante: string;
    custo_unitario: string | null;
    documento_referencia: string | null;
    motivo: string;
    local_nome: string;
    local_codigo: string;
    usuario_nome: string | null;
    fornecedor_nome: string | null;
    ocorrido_em: string;
};

type ProdutoShowPageProps = {
    produto: ProdutoFichaDetail;
    consolidadoSaldos: {
        quantidade_fisica: string;
        quantidade_reservada: string;
        quantidade_disponivel: string;
        valor_patrimonial: string;
        locais_count: number;
        abaixo_minimo_global: boolean;
    };
    saldosPorLocal: SaldoLocalRow[];
    movimentacoesRecentes: MovimentacaoRecenteRow[];
    canManage: boolean;
};

export default function ProdutoShowPage({
    produto,
    consolidadoSaldos,
    saldosPorLocal,
    movimentacoesRecentes,
    canManage,
}: ProdutoShowPageProps) {
    const [copiedField, setCopiedField] = useState<'sku' | 'barcode' | null>(
        null,
    );
    const [archiveModalOpen, setArchiveModalOpen] = useState(false);
    const [isMutating, setIsMutating] = useState(false);

    const decimals = produto.unidade_medida.casas_decimais;
    const sigla = produto.unidade_medida.sigla;

    function handleCopy(field: 'sku' | 'barcode', text: string) {
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            void navigator.clipboard.writeText(text);
            setCopiedField(field);
            window.setTimeout(() => {
                setCopiedField((prev) => (prev === field ? null : prev));
            }, 1800);
        }
    }

    function handleArchive() {
        setIsMutating(true);
        router.delete(destroyProduto.url(produto.id), {
            preserveScroll: true,
            onFinish: () => {
                setIsMutating(false);
                setArchiveModalOpen(false);
            },
        });
    }

    function handleRestore() {
        setIsMutating(true);
        router.post(
            restoreProduto.url(produto.id),
            { confirmacao: true },
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsMutating(false);
                },
            },
        );
    }

    const saldoColumns: GlassTableColumn<SaldoLocalRow>[] = [
        {
            key: 'local',
            header: 'Local & Endereçamento',
            render: (row) => (
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="font-semibold text-slate-900 dark:text-slate-100">
                            {row.local_nome}
                        </span>
                        <GlassBadge tone={row.local_tipo_tone}>
                            {row.local_tipo_label}
                        </GlassBadge>
                        {row.local_padrao && (
                            <GlassBadge tone="accent">
                                <StarIcon className="h-3 w-3" />
                                <span>Padrão</span>
                            </GlassBadge>
                        )}
                    </div>
                    <div className="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                        <span className="rounded-md bg-slate-900/5 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-700 tabular-nums dark:bg-white/8 dark:text-slate-300">
                            {row.local_codigo}
                        </span>
                        <span>
                            {row.localizacao_interna
                                ? `End.: ${row.localizacao_interna}`
                                : 'Sem corredor/prateleira'}
                        </span>
                    </div>
                </div>
            ),
        },
        {
            key: 'fisico',
            header: 'Físico',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="text-slate-700 dark:text-slate-200">
                    {formatQuantity(row.quantidade, decimals, sigla)}
                </span>
            ),
        },
        {
            key: 'reservado',
            header: 'Reservado',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="text-slate-500 dark:text-slate-400">
                    {formatQuantity(row.quantidade_reservada, decimals, sigla)}
                </span>
            ),
        },
        {
            key: 'disponivel',
            header: 'Disponível',
            align: 'right',
            tabular: true,
            render: (row) => (
                <div className="inline-flex items-center justify-end gap-1.5 font-semibold text-slate-900 dark:text-slate-100">
                    {row.abaixo_minimo && (
                        <AlertTriangleIcon className="h-3.5 w-3.5 text-amber-500 dark:text-amber-400" />
                    )}
                    <span>
                        {formatQuantity(
                            row.quantidade_disponivel,
                            decimals,
                            sigla,
                        )}
                    </span>
                </div>
            ),
        },
        {
            key: 'custo_medio',
            header: 'Custo Médio',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="text-xs font-medium text-slate-700 dark:text-slate-300">
                    {formatUnitCostBRL(row.custo_medio)}
                </span>
            ),
        },
        {
            key: 'ultima_mov',
            header: 'Último Giro',
            align: 'right',
            tabular: true,
            render: (row) => (
                <span className="text-xs text-slate-500 dark:text-slate-400">
                    {formatDateTimePtBr(row.ultima_movimentacao_em)}
                </span>
            ),
        },
    ];

    const movColumns: GlassTableColumn<MovimentacaoRecenteRow>[] = [
        {
            key: 'data',
            header: 'Data / Operação',
            tabular: true,
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="font-medium text-slate-800 dark:text-slate-200">
                        {formatDateTimePtBr(row.ocorrido_em)}
                    </p>
                    {row.codigo_operacao && (
                        <p className="font-mono text-[11px] text-slate-500 dark:text-slate-400">
                            {row.codigo_operacao}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'tipo',
            header: 'Natureza & Local',
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="font-semibold text-slate-900 dark:text-slate-100">
                        {row.tipo_label}
                    </p>
                    <p className="text-slate-500 dark:text-slate-400">
                        {row.local_codigo} · {row.local_nome}
                    </p>
                </div>
            ),
        },
        {
            key: 'motivo',
            header: 'Motivo / Documento',
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="text-slate-800 dark:text-slate-200">
                        {row.motivo}
                    </p>
                    <p className="text-slate-500 dark:text-slate-400">
                        {[
                            row.documento_referencia
                                ? `Doc: ${row.documento_referencia}`
                                : null,
                            row.usuario_nome
                                ? `Resp: ${row.usuario_nome}`
                                : null,
                        ]
                            .filter(Boolean)
                            .join(' · ') || '—'}
                    </p>
                </div>
            ),
        },
        {
            key: 'quantidade',
            header: 'Qtd. / Saldo Resultante',
            align: 'right',
            tabular: true,
            render: (row) => (
                <div className="space-y-0.5 text-xs">
                    <p className="font-semibold text-slate-900 dark:text-slate-100">
                        {formatQuantity(row.quantidade, decimals, sigla)}
                    </p>
                    <p className="text-slate-500 dark:text-slate-400">
                        Saldo:{' '}
                        {formatQuantity(row.saldo_resultante, decimals, sigla)}
                    </p>
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={`Ficha 360º · ${produto.nome}`} />

            <AppLayout
                activeNav="products"
                title={produto.nome}
                subtitle="Ficha 360º do item — especificações multi-segmento, precificação, saldos por local e histórico."
                headerAction={
                    <div className="flex flex-wrap items-center gap-2">
                        <Link href={produtosIndex.url()} prefetch>
                            <GlassButton variant="secondary" size="sm">
                                <ArrowLeftIcon className="h-4 w-4" />
                                <span>Catálogo</span>
                            </GlassButton>
                        </Link>

                        {canManage && !produto.arquivado && (
                            <>
                                <Link
                                    href={editProduto.url(produto.id)}
                                    prefetch
                                >
                                    <GlassButton variant="primary" size="sm">
                                        <PencilIcon className="h-3.5 w-3.5" />
                                        <span>Editar</span>
                                    </GlassButton>
                                </Link>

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

                        {canManage && produto.arquivado && (
                            <GlassButton
                                variant="primary"
                                size="sm"
                                disabled={isMutating}
                                onClick={handleRestore}
                            >
                                <RotateCcwIcon className="h-3.5 w-3.5" />
                                <span>
                                    {isMutating
                                        ? 'Restaurando...'
                                        : 'Restaurar Produto'}
                                </span>
                            </GlassButton>
                        )}
                    </div>
                }
            >
                {/* Header Badges & Copyable Identifiers */}
                <GlassPanel padding="md" className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div className="flex flex-wrap items-center gap-2">
                            <GlassBadge tone={produto.tipo_tone} dot>
                                {produto.tipo_label}
                            </GlassBadge>

                            {produto.arquivado ? (
                                <GlassBadge tone="warning" dot>
                                    Arquivado
                                </GlassBadge>
                            ) : produto.ativo ? (
                                <GlassBadge tone="success" dot>
                                    Ativo
                                </GlassBadge>
                            ) : (
                                <GlassBadge tone="danger" dot>
                                    Inativo
                                </GlassBadge>
                            )}

                            {produto.exige_numero_serie && (
                                <GlassBadge tone="accent">
                                    Exige Número de Série
                                </GlassBadge>
                            )}

                            {!produto.controla_estoque && (
                                <GlassBadge tone="neutral">
                                    Sem Controle de Saldo
                                </GlassBadge>
                            )}
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                onClick={() => handleCopy('sku', produto.sku)}
                                title="Copiar SKU para a área de transferência"
                                className="glass-subtle inline-flex cursor-pointer items-center gap-2 rounded-xl px-3 py-1.5 font-mono text-xs font-semibold text-slate-800 tabular-nums transition-colors hover:bg-white/80 dark:text-slate-100 dark:hover:bg-white/10"
                            >
                                <span>SKU: {produto.sku}</span>
                                {copiedField === 'sku' ? (
                                    <CheckIcon className="h-3.5 w-3.5 text-emerald-500" />
                                ) : (
                                    <CopyIcon className="h-3.5 w-3.5 text-slate-400" />
                                )}
                            </button>

                            {produto.codigo_barras && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        handleCopy(
                                            'barcode',
                                            produto.codigo_barras ?? '',
                                        )
                                    }
                                    title="Copiar código de barras"
                                    className="glass-subtle inline-flex cursor-pointer items-center gap-2 rounded-xl px-3 py-1.5 font-mono text-xs font-medium text-slate-700 tabular-nums transition-colors hover:bg-white/80 dark:text-slate-200 dark:hover:bg-white/10"
                                >
                                    <BarcodeIcon className="h-3.5 w-3.5 text-slate-400" />
                                    <span>{produto.codigo_barras}</span>
                                    {copiedField === 'barcode' ? (
                                        <CheckIcon className="h-3.5 w-3.5 text-emerald-500" />
                                    ) : (
                                        <CopyIcon className="h-3.5 w-3.5 text-slate-400" />
                                    )}
                                </button>
                            )}
                        </div>
                    </div>
                </GlassPanel>

                {/* KPI Summary Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Saldo Disponível Global"
                        value={
                            produto.controla_estoque
                                ? formatQuantity(
                                      consolidadoSaldos.quantidade_disponivel,
                                      decimals,
                                      sigla,
                                  )
                                : 'Não aplicável'
                        }
                        detail={
                            produto.controla_estoque
                                ? `Físico: ${formatQuantity(consolidadoSaldos.quantidade_fisica, decimals, sigla)} · Reservado: ${formatQuantity(consolidadoSaldos.quantidade_reservada, decimals, sigla)}`
                                : 'Item configurado sem controle físico de estoque'
                        }
                        icon={<LayersIcon className="h-5 w-5" />}
                        badge={
                            consolidadoSaldos.abaixo_minimo_global
                                ? { label: 'Reposição', tone: 'warning' }
                                : { label: 'Consolidado', tone: 'accent' }
                        }
                    />

                    <GlassStatCard
                        label="Preço de Custo Base"
                        value={formatUnitCostBRL(produto.preco_custo)}
                        detail={`Patrimônio atual: ${formatCurrencyBRL(consolidadoSaldos.valor_patrimonial)}`}
                        icon={<ScaleIcon className="h-5 w-5" />}
                    />

                    <GlassStatCard
                        label="Preço de Venda"
                        value={
                            produto.preco_venda !== null
                                ? formatCurrencyBRL(produto.preco_venda)
                                : 'Uso Interno'
                        }
                        detail={
                            produto.preco_venda !== null
                                ? `Margem ${formatPercentage(produto.margem_venda_percentual)} · Markup ${formatPercentage(produto.markup_custo_percentual)}`
                                : 'Sem comercialização avulsa definida'
                        }
                        icon={<TagIcon className="h-5 w-5" />}
                        badge={{
                            label:
                                produto.preco_venda !== null
                                    ? 'Comercial'
                                    : 'Consumo',
                            tone:
                                produto.preco_venda !== null
                                    ? 'success'
                                    : 'neutral',
                        }}
                    />

                    <GlassStatCard
                        label="Faixa Operacional"
                        value={`Mín. ${formatQuantity(produto.estoque_minimo, decimals, sigla)}`}
                        detail={
                            produto.estoque_maximo !== null
                                ? `Máx. ${formatQuantity(produto.estoque_maximo, decimals, sigla)} · ${formatInteger(consolidadoSaldos.locais_count)} local(is)`
                                : `Sem limite máximo · ${formatInteger(consolidadoSaldos.locais_count)} local(is)`
                        }
                        icon={<MapPinIcon className="h-5 w-5" />}
                    />
                </div>

                {/* Technical Profile & Dynamic Attributes */}
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <GlassPanel
                        padding="lg"
                        className="space-y-5 lg:col-span-7"
                    >
                        <div className="border-b border-slate-900/6 pb-3.5 dark:border-white/8">
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                Ficha Técnica e Classificação
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Vínculos estruturais, fabricante, unidade de
                                medida e observações do item.
                            </p>
                        </div>

                        <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="glass-subtle rounded-2xl p-4">
                                <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                    Categoria Hierárquica
                                </dt>
                                <dd className="mt-1 text-sm font-medium text-slate-900 dark:text-slate-100">
                                    {produto.categoria?.caminho_completo ??
                                        'Sem categoria vinculada'}
                                </dd>
                            </div>

                            <div className="glass-subtle rounded-2xl p-4">
                                <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                    Unidade de Medida
                                </dt>
                                <dd className="mt-1 text-sm font-medium text-slate-900 dark:text-slate-100">
                                    {produto.unidade_medida.nome} (
                                    {produto.unidade_medida.sigla})
                                </dd>
                                <dd className="text-xs text-slate-500 dark:text-slate-400">
                                    {produto.unidade_medida
                                        .permite_fracionamento
                                        ? `Fracionável (${produto.unidade_medida.casas_decimais} casas decimais)`
                                        : 'Contagem inteira'}
                                </dd>
                            </div>

                            <div className="glass-subtle rounded-2xl p-4">
                                <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                    Fornecedor Padrão
                                </dt>
                                <dd className="mt-1 text-sm font-medium text-slate-900 dark:text-slate-100">
                                    {produto.fornecedor_padrao ? (
                                        <Link
                                            href={showFornecedor.url(
                                                produto.fornecedor_padrao.id,
                                            )}
                                            prefetch
                                            className="text-sky-600 hover:underline dark:text-sky-400"
                                        >
                                            {produto.fornecedor_padrao.nome}
                                            {produto.fornecedor_padrao.arquivado
                                                ? ' (Arquivado)'
                                                : ''}
                                        </Link>
                                    ) : (
                                        'Não definido'
                                    )}
                                </dd>
                            </div>

                            <div className="glass-subtle rounded-2xl p-4">
                                <dt className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                    Marca & Modelo
                                </dt>
                                <dd className="mt-1 text-sm font-medium text-slate-900 dark:text-slate-100">
                                    {[produto.marca, produto.modelo]
                                        .filter(Boolean)
                                        .join(' · ') || '—'}
                                </dd>
                            </div>
                        </dl>

                        <div className="glass-subtle rounded-2xl p-4">
                            <p className="text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                Descrição Técnica
                            </p>
                            <p className="mt-1.5 text-sm whitespace-pre-line text-slate-700 dark:text-slate-300">
                                {produto.descricao ??
                                    'Nenhuma descrição complementar cadastrada para este item.'}
                            </p>
                        </div>
                    </GlassPanel>

                    <GlassPanel
                        padding="lg"
                        className="space-y-5 lg:col-span-5"
                    >
                        <div className="flex items-center justify-between gap-2 border-b border-slate-900/6 pb-3.5 dark:border-white/8">
                            <div>
                                <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                    Atributos Customizados
                                </h2>
                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    Propriedades específicas armazenadas em JSON
                                    (`RN-001`).
                                </p>
                            </div>
                            <GlassBadge tone="neutral">
                                {formatInteger(produto.atributos.length)}
                            </GlassBadge>
                        </div>

                        {produto.atributos.length === 0 ? (
                            <GlassEmptyState
                                icon={<CubeIcon className="h-5 w-5" />}
                                title="Sem atributos customizados"
                                description="Edite o produto para registrar características como Voltagem, Cor, Tamanho ou Compatibilidade."
                            />
                        ) : (
                            <div className="glass-subtle divide-y divide-slate-900/6 overflow-hidden rounded-2xl dark:divide-white/8">
                                {produto.atributos.map((item) => (
                                    <div
                                        key={item.chave}
                                        className="flex items-center justify-between gap-4 px-4 py-3 text-sm"
                                    >
                                        <span className="font-medium text-slate-600 dark:text-slate-400">
                                            {item.chave}
                                        </span>
                                        <span className="text-right font-semibold text-slate-900 dark:text-slate-100">
                                            {item.valor}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}
                    </GlassPanel>
                </div>

                {/* Stock Distribution by Location */}
                <GlassPanel padding="lg" className="space-y-5">
                    <div>
                        <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                            Distribuição de Saldos por Local de Estoque
                        </h2>
                        <p className="text-xs text-slate-500 dark:text-slate-400">
                            Posições independentes de quantidade física, reserva
                            ativa, saldo disponível e endereçamento interno.
                        </p>
                    </div>

                    <GlassTable
                        columns={saldoColumns}
                        rows={saldosPorLocal}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={<MapPinIcon className="h-5 w-5" />}
                                title="Nenhuma posição de saldo inicializada"
                                description="As posições por depósito, loja ou bancada aparecerão automaticamente após vincular locais ou registrar movimentações."
                            />
                        }
                    />
                </GlassPanel>

                {/* Recent Stock Movements */}
                <GlassPanel padding="lg" className="space-y-5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                Histórico Recente de Movimentações
                            </h2>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Últimos lançamentos auditáveis registrados no
                                razão deste item (
                                {formatInteger(produto.movimentacoes_count)} no
                                total).
                            </p>
                        </div>
                    </div>

                    <GlassTable
                        columns={movColumns}
                        rows={movimentacoesRecentes}
                        getRowKey={(row) => row.id}
                        emptyState={
                            <GlassEmptyState
                                icon={
                                    <ArrowsRightLeftIcon className="h-5 w-5" />
                                }
                                title="Sem movimentações registradas"
                                description="Entradas, saídas, reservas, transferências e estornos deste produto serão listados cronologicamente aqui."
                            />
                        }
                    />
                </GlassPanel>
            </AppLayout>

            <GlassModal
                open={archiveModalOpen}
                onClose={() => {
                    if (!isMutating) {
                        setArchiveModalOpen(false);
                    }
                }}
                size="sm"
                title="Arquivar produto"
                description={`Deseja arquivar ${produto.nome} (${produto.sku})?`}
                footer={
                    <>
                        <GlassButton
                            type="button"
                            variant="secondary"
                            disabled={isMutating}
                            onClick={() => setArchiveModalOpen(false)}
                        >
                            Cancelar
                        </GlassButton>
                        <GlassButton
                            type="button"
                            variant="danger"
                            disabled={isMutating}
                            onClick={handleArchive}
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
                    Caso existam saldos físicos positivos ou reservas ativas em
                    qualquer local, o arquivamento será impedido para proteger a
                    integridade do inventário.
                </p>
            </GlassModal>
        </>
    );
}
