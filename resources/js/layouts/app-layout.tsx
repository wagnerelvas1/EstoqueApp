import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { BrandLogo } from '@/components/brand-logo';
import { GlassBadge } from '@/components/glass-ui';
import {
    ArrowsRightLeftIcon,
    BuildingStoreIcon,
    CubeIcon,
    LayersIcon,
    MapPinIcon,
    MenuIcon,
    MoonIcon,
    SlidersIcon,
    SunIcon,
    XIcon,
} from '@/components/icons';
import { useAppearance } from '@/lib/appearance';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import { edit as settingsEdit } from '@/routes/settings';

type AppLayoutProps = {
    title: string;
    subtitle?: string;
    activeNav: 'overview' | 'settings';
    headerAction?: ReactNode;
    children: ReactNode;
};

type PlannedModuleItem = {
    label: string;
    icon: ReactNode;
};

const plannedModules: ReadonlyArray<PlannedModuleItem> = [
    {
        label: 'Catálogo de Produtos',
        icon: <CubeIcon className="h-4 w-4" />,
    },
    {
        label: 'Saldos & Locais',
        icon: <MapPinIcon className="h-4 w-4" />,
    },
    {
        label: 'Movimentações',
        icon: <ArrowsRightLeftIcon className="h-4 w-4" />,
    },
    {
        label: 'Fornecedores',
        icon: <BuildingStoreIcon className="h-4 w-4" />,
    },
];

export function AppLayout({
    title,
    subtitle,
    activeNav,
    headerAction,
    children,
}: AppLayoutProps) {
    const { auth } = usePage().props;
    const { isDark } = useAppearance();
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    const navigationContent = (
        <div className="flex h-full flex-col justify-between gap-6">
            <div className="space-y-6">
                <div className="flex items-center justify-between px-1">
                    <Link
                        href={home.url()}
                        prefetch
                        className="focus:outline-none"
                    >
                        <BrandLogo
                            size="md"
                            subtitle="Controle Multi-Segmento"
                        />
                    </Link>

                    <button
                        type="button"
                        onClick={() => setMobileMenuOpen(false)}
                        aria-label="Fechar menu de navegação"
                        className="glass-subtle flex h-9 w-9 items-center justify-center rounded-xl text-slate-600 lg:hidden dark:text-slate-300"
                    >
                        <XIcon className="h-4 w-4" />
                    </button>
                </div>

                <nav aria-label="Navegação principal" className="space-y-1.5">
                    <p className="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                        Plataforma
                    </p>

                    <Link
                        href={home.url()}
                        prefetch
                        onClick={() => setMobileMenuOpen(false)}
                        className={cn(
                            'flex items-center justify-between rounded-2xl px-3.5 py-2.5 text-sm font-medium transition-all duration-150',
                            activeNav === 'overview'
                                ? 'bg-sky-500/12 text-sky-700 shadow-[inset_0_1px_0_0_rgba(255,255,255,0.65)] ring-1 ring-sky-500/20 dark:bg-sky-400/14 dark:text-sky-300 dark:shadow-[inset_0_1px_0_0_rgba(255,255,255,0.12)] dark:ring-sky-400/25'
                                : 'text-slate-600 hover:bg-slate-900/4 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/6 dark:hover:text-white',
                        )}
                    >
                        <span className="flex items-center gap-3">
                            <LayersIcon className="h-4 w-4" />
                            <span>Visão Geral</span>
                        </span>
                    </Link>

                    <Link
                        href={settingsEdit.url()}
                        prefetch
                        onClick={() => setMobileMenuOpen(false)}
                        className={cn(
                            'flex items-center justify-between rounded-2xl px-3.5 py-2.5 text-sm font-medium transition-all duration-150',
                            activeNav === 'settings'
                                ? 'bg-sky-500/12 text-sky-700 shadow-[inset_0_1px_0_0_rgba(255,255,255,0.65)] ring-1 ring-sky-500/20 dark:bg-sky-400/14 dark:text-sky-300 dark:shadow-[inset_0_1px_0_0_rgba(255,255,255,0.12)] dark:ring-sky-400/25'
                                : 'text-slate-600 hover:bg-slate-900/4 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/6 dark:hover:text-white',
                        )}
                    >
                        <span className="flex items-center gap-3">
                            <SlidersIcon className="h-4 w-4" />
                            <span>Configurações</span>
                        </span>
                        <span className="text-[11px] text-slate-400 dark:text-slate-500">
                            {isDark ? 'Escuro' : 'Claro'}
                        </span>
                    </Link>
                </nav>

                <div className="space-y-1.5 pt-2">
                    <p className="px-3 pb-1 text-[11px] font-semibold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                        Módulos de Estoque
                    </p>

                    {plannedModules.map((module) => (
                        <div
                            key={module.label}
                            className="flex items-center justify-between rounded-2xl px-3.5 py-2 text-sm text-slate-400 dark:text-slate-500"
                        >
                            <span className="flex items-center gap-3">
                                {module.icon}
                                <span>{module.label}</span>
                            </span>
                            <span className="rounded-full bg-slate-900/4 px-2 py-0.5 text-[10px] font-medium text-slate-500 dark:bg-white/6 dark:text-slate-400">
                                Em breve
                            </span>
                        </div>
                    ))}
                </div>
            </div>

            <div className="glass-subtle rounded-2xl p-3.5">
                <div className="flex items-center justify-between gap-2">
                    <div className="min-w-0">
                        <p className="truncate text-xs font-semibold text-slate-800 dark:text-slate-200">
                            {auth.user ? auth.user.name : 'Ambiente EstoqueApp'}
                        </p>
                        <p className="truncate text-[11px] text-slate-500 dark:text-slate-400">
                            {auth.user
                                ? auth.user.email
                                : 'Design Liquid Glass ativo'}
                        </p>
                    </div>
                    <GlassBadge tone="accent">v1.0</GlassBadge>
                </div>
            </div>
        </div>
    );

    return (
        <div className="liquid-canvas min-h-screen text-slate-900 dark:text-slate-100">
            <div className="mx-auto flex min-h-screen max-w-7xl gap-6 p-4 sm:p-6 lg:p-8">
                {/* Desktop Floating Glass Sidebar */}
                <aside className="hidden w-68 shrink-0 lg:block">
                    <div className="glass-nav sticky top-8 flex h-[calc(100vh-4rem)] flex-col rounded-3xl p-5">
                        {navigationContent}
                    </div>
                </aside>

                {/* Mobile Navigation Drawer */}
                {mobileMenuOpen && (
                    <div
                        className="fixed inset-0 z-50 flex lg:hidden"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Menu principal"
                    >
                        <div
                            className="fixed inset-0 bg-slate-950/35 backdrop-blur-xs"
                            onClick={() => setMobileMenuOpen(false)}
                        />
                        <div className="glass-nav relative z-10 flex h-full w-76 max-w-[85vw] flex-col p-5">
                            {navigationContent}
                        </div>
                    </div>
                )}

                {/* Main Workspace Column */}
                <div className="flex min-w-0 flex-1 flex-col gap-6">
                    <header className="glass-nav sticky top-4 z-30 flex flex-wrap items-center justify-between gap-4 rounded-3xl px-5 py-4 sm:px-6">
                        <div className="flex items-center gap-3">
                            <button
                                type="button"
                                onClick={() => setMobileMenuOpen(true)}
                                aria-label="Abrir menu de navegação"
                                className="glass-subtle flex h-10 w-10 items-center justify-center rounded-2xl text-slate-700 lg:hidden dark:text-slate-200"
                            >
                                <MenuIcon className="h-5 w-5" />
                            </button>

                            <div>
                                <h1 className="text-lg font-semibold tracking-tight text-slate-900 sm:text-xl dark:text-slate-50">
                                    {title}
                                </h1>
                                {subtitle && (
                                    <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                        {subtitle}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div className="flex items-center gap-3">
                            {headerAction}

                            <Link
                                href={settingsEdit.url()}
                                prefetch
                                title="Alternar tema nas Configurações"
                                className="glass-subtle inline-flex items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-white/80 dark:text-slate-200 dark:hover:bg-white/10"
                            >
                                {isDark ? (
                                    <>
                                        <MoonIcon className="h-4 w-4 text-sky-400" />
                                        <span className="hidden sm:inline">
                                            Tema Escuro
                                        </span>
                                    </>
                                ) : (
                                    <>
                                        <SunIcon className="h-4 w-4 text-amber-500" />
                                        <span className="hidden sm:inline">
                                            Tema Claro
                                        </span>
                                    </>
                                )}
                            </Link>
                        </div>
                    </header>

                    <main className="flex-1 space-y-6 pb-8">{children}</main>
                </div>
            </div>
        </div>
    );
}
