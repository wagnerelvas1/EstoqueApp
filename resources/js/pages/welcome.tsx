import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import {
    GlassBadge,
    GlassButton,
    GlassInput,
    GlassPanel,
    GlassStatCard,
} from '@/components/glass-ui';
import {
    ArrowsRightLeftIcon,
    CubeIcon,
    MapPinIcon,
    SearchIcon,
    ShieldCheckIcon,
    SlidersIcon,
    SparklesIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import { edit as settingsEdit } from '@/routes/settings';

type SampleStockItem = {
    sku: string;
    name: string;
    segment: string;
    location: string;
    available: string;
    reserved: string;
    status: 'healthy' | 'reserved' | 'low';
};

const sampleStockItems: ReadonlyArray<SampleStockItem> = [
    {
        sku: 'PEC-USBC-001',
        name: 'Conector USB-C Reversível 24 Pinos',
        segment: 'Assistência Técnica',
        location: 'Bancada 01',
        available: '148 UN',
        reserved: '12 UN',
        status: 'healthy',
    },
    {
        sku: 'MOD-OLED-610',
        name: 'Módulo Display OLED 6.1" Original',
        segment: 'Assistência Técnica',
        location: 'Cofre Componentes',
        available: '9 UN',
        reserved: '4 UN',
        status: 'reserved',
    },
    {
        sku: 'CAB-CAT6-305',
        name: 'Bobina Cabo UTP Cat6 Puro Cobre',
        segment: 'Distribuição & Redes',
        location: 'Depósito Central',
        available: '62,50 M',
        reserved: '0,00 M',
        status: 'low',
    },
    {
        sku: 'KIT-ESD-PRO',
        name: 'Manta Antiestática Magnética S-160',
        segment: 'Varejo Especializado',
        location: 'Loja Matriz',
        available: '34 UN',
        reserved: '2 UN',
        status: 'healthy',
    },
];

const supportedSegments = [
    'Varejo & Lojas',
    'Assistência Técnica',
    'Almoxarifado Interno',
    'Distribuidoras',
] as const;

export default function Welcome() {
    const [searchQuery, setSearchQuery] = useState('');

    const normalizedQuery = searchQuery.trim().toLowerCase();
    const filteredItems = sampleStockItems.filter((item) => {
        if (!normalizedQuery) {
            return true;
        }

        return (
            item.name.toLowerCase().includes(normalizedQuery) ||
            item.sku.toLowerCase().includes(normalizedQuery) ||
            item.location.toLowerCase().includes(normalizedQuery)
        );
    });

    return (
        <>
            <Head title="Visão Geral" />

            <AppLayout
                activeNav="overview"
                title="Visão Geral"
                subtitle="Controle de estoque minimalista, preciso e adaptável a múltiplos segmentos."
                headerAction={
                    <Link href={settingsEdit.url()} prefetch>
                        <GlassButton variant="secondary" size="sm">
                            <SlidersIcon className="h-4 w-4" />
                            <span>Configurações</span>
                        </GlassButton>
                    </Link>
                }
            >
                {/* Hero Identity Panel */}
                <GlassPanel padding="lg" className="relative overflow-hidden">
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute -top-24 -right-24 h-64 w-64 rounded-full bg-sky-400/15 blur-3xl dark:bg-sky-500/12"
                    />

                    <div className="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                        <div className="max-w-2xl space-y-4">
                            <GlassBadge tone="accent">
                                <SparklesIcon className="h-3.5 w-3.5" />
                                <span>EstoqueApp · Design Liquid Glass</span>
                            </GlassBadge>

                            <h2 className="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
                                Clareza óptica para cada item, local e
                                movimentação.
                            </h2>

                            <p className="text-sm leading-relaxed text-slate-600 sm:text-base dark:text-slate-300">
                                Projetado com superfícies translúcidas em
                                camadas e hierarquia minimalista para manter
                                saldos físicos, reservas e auditorias sempre
                                legíveis — no tema claro ou escuro.
                            </p>

                            <div className="flex flex-wrap gap-2 pt-1">
                                {supportedSegments.map((segment) => (
                                    <GlassBadge key={segment} tone="neutral">
                                        {segment}
                                    </GlassBadge>
                                ))}
                            </div>
                        </div>

                        <div className="flex shrink-0 flex-wrap items-center gap-3">
                            <Link href={settingsEdit.url()} prefetch>
                                <GlassButton variant="primary" size="lg">
                                    <SlidersIcon className="h-4 w-4" />
                                    <span>Personalizar Tema</span>
                                </GlassButton>
                            </Link>
                        </div>
                    </div>
                </GlassPanel>

                {/* Core Architecture KPI Cards */}
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <GlassStatCard
                        label="Catálogo Flexível"
                        value="DECIMAL(15,4)"
                        detail="Suporte nativo a itens inteiros, fracionáveis e número de série"
                        icon={<CubeIcon className="h-5 w-5" />}
                        badge={{ label: 'Multi-nicho', tone: 'accent' }}
                    />
                    <GlassStatCard
                        label="Posições de Saldo"
                        value="Multi-local"
                        detail="Separação exata entre quantidade física e reserva ativa"
                        icon={<MapPinIcon className="h-5 w-5" />}
                        badge={{ label: 'Unicidade', tone: 'success' }}
                    />
                    <GlassStatCard
                        label="Rastreabilidade"
                        value="100% Auditável"
                        detail="Histórico imutável de entradas, saídas, ajustes e estornos"
                        icon={<ArrowsRightLeftIcon className="h-5 w-5" />}
                        badge={{ label: 'Transacional', tone: 'neutral' }}
                    />
                    <GlassStatCard
                        label="Integridade"
                        value="Protegida"
                        detail="Bloqueio automático contra exclusão de vínculos históricos"
                        icon={<ShieldCheckIcon className="h-5 w-5" />}
                        badge={{ label: 'Consistente', tone: 'success' }}
                    />
                </div>

                {/* Interactive Liquid Glass Stock Table Preview */}
                <GlassPanel padding="lg" className="space-y-5">
                    <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div>
                            <h3 className="text-base font-semibold tracking-tight text-slate-900 dark:text-slate-100">
                                Demonstrativo Visual de Posição de Estoque
                            </h3>
                            <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                Prévia da leitura tabular, indicadores
                                semânticos e filtros em superfície Liquid Glass.
                            </p>
                        </div>

                        <div className="w-full sm:w-72">
                            <GlassInput
                                type="search"
                                value={searchQuery}
                                onChange={(e) => setSearchQuery(e.target.value)}
                                placeholder="Filtrar por SKU, item ou local..."
                                aria-label="Filtrar demonstrativo de itens"
                                icon={<SearchIcon className="h-4 w-4" />}
                            />
                        </div>
                    </div>

                    <div className="glass-subtle overflow-hidden rounded-2xl">
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead>
                                    <tr className="border-b border-slate-900/6 text-xs font-medium tracking-wider text-slate-500 uppercase dark:border-white/8 dark:text-slate-400">
                                        <th className="px-4 py-3.5">
                                            Item & SKU
                                        </th>
                                        <th className="px-4 py-3.5">Local</th>
                                        <th className="px-4 py-3.5 text-right">
                                            Disponível
                                        </th>
                                        <th className="px-4 py-3.5 text-right">
                                            Reservado
                                        </th>
                                        <th className="px-4 py-3.5 text-right">
                                            Status
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-900/5 dark:divide-white/6">
                                    {filteredItems.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={5}
                                                className="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400"
                                            >
                                                Nenhum item correspondente ao
                                                filtro informado.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredItems.map((item) => (
                                            <tr
                                                key={item.sku}
                                                className="transition-colors hover:bg-white/45 dark:hover:bg-white/4"
                                            >
                                                <td className="px-4 py-3.5">
                                                    <p className="font-medium text-slate-900 dark:text-slate-100">
                                                        {item.name}
                                                    </p>
                                                    <p className="text-xs text-slate-500 tabular-nums dark:text-slate-400">
                                                        {item.sku} ·{' '}
                                                        {item.segment}
                                                    </p>
                                                </td>
                                                <td className="px-4 py-3.5 text-slate-600 dark:text-slate-300">
                                                    {item.location}
                                                </td>
                                                <td className="px-4 py-3.5 text-right font-medium text-slate-900 tabular-nums dark:text-slate-100">
                                                    {item.available}
                                                </td>
                                                <td className="px-4 py-3.5 text-right text-slate-500 tabular-nums dark:text-slate-400">
                                                    {item.reserved}
                                                </td>
                                                <td className="px-4 py-3.5 text-right">
                                                    {item.status ===
                                                        'healthy' && (
                                                        <GlassBadge
                                                            tone="success"
                                                            dot
                                                        >
                                                            Disponível
                                                        </GlassBadge>
                                                    )}
                                                    {item.status ===
                                                        'reserved' && (
                                                        <GlassBadge
                                                            tone="accent"
                                                            dot
                                                        >
                                                            Reserva OS
                                                        </GlassBadge>
                                                    )}
                                                    {item.status === 'low' && (
                                                        <GlassBadge
                                                            tone="warning"
                                                            dot
                                                        >
                                                            Reposição
                                                        </GlassBadge>
                                                    )}
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </GlassPanel>
            </AppLayout>
        </>
    );
}
