import { Form, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { BrandLogo } from '@/components/brand-logo';
import type { BadgeTone } from '@/components/glass-ui';
import { GlassBadge, GlassFlashBanner } from '@/components/glass-ui';
import {
    ArrowsRightLeftIcon,
    BuildingStoreIcon,
    CubeIcon,
    FolderTreeIcon,
    LayersIcon,
    LogInIcon,
    LogOutIcon,
    MapPinIcon,
    MenuIcon,
    MoonIcon,
    ScaleIcon,
    SlidersIcon,
    SunIcon,
    UsersIcon,
    XIcon,
} from '@/components/icons';
import { useAppearance } from '@/lib/appearance';
import { cn } from '@/lib/utils';
import { home, login, logout } from '@/routes';
import { index as categoriasIndex } from '@/routes/categorias';
import { index as fornecedoresIndex } from '@/routes/fornecedores';
import { index as locaisEstoqueIndex } from '@/routes/locais-estoque';
import { index as produtosIndex } from '@/routes/produtos';
import { edit as settingsEdit } from '@/routes/settings';
import { index as unidadesMedidaIndex } from '@/routes/unidades-medida';
import { index as usersIndex } from '@/routes/users';

export type AppNavKey =
    | 'overview'
    | 'users'
    | 'settings'
    | 'units'
    | 'categories'
    | 'locations'
    | 'suppliers'
    | 'products'
    | 'balances'
    | 'movements'
    | 'transfers'
    | 'reservations'
    | 'serials'
    | 'inventories'
    | 'reports';

type AppLayoutProps = {
    title: string;
    subtitle?: string;
    activeNav: AppNavKey;
    headerAction?: ReactNode;
    children: ReactNode;
};

type StockModuleNavItem = {
    key: AppNavKey;
    label: string;
    icon: ReactNode;
    href?: string;
};

const stockModuleItems: ReadonlyArray<StockModuleNavItem> = [
    {
        key: 'categories',
        label: 'Categorias',
        icon: <FolderTreeIcon className="h-4 w-4" />,
        href: categoriasIndex.url(),
    },
    {
        key: 'units',
        label: 'Unidades de Medida',
        icon: <ScaleIcon className="h-4 w-4" />,
        href: unidadesMedidaIndex.url(),
    },
    {
        key: 'locations',
        label: 'Locais de Estoque',
        icon: <MapPinIcon className="h-4 w-4" />,
        href: locaisEstoqueIndex.url(),
    },
    {
        key: 'products',
        label: 'Catálogo de Produtos',
        icon: <CubeIcon className="h-4 w-4" />,
        href: produtosIndex.url(),
    },
    {
        key: 'suppliers',
        label: 'Fornecedores',
        icon: <BuildingStoreIcon className="h-4 w-4" />,
        href: fornecedoresIndex.url(),
    },
    {
        key: 'balances',
        label: 'Posição de Saldos',
        icon: <LayersIcon className="h-4 w-4" />,
    },
    {
        key: 'movements',
        label: 'Movimentações',
        icon: <ArrowsRightLeftIcon className="h-4 w-4" />,
    },
];

function resolveRoleTone(perfil?: string): BadgeTone {
    if (perfil === 'admin') {
        return 'accent';
    }

    if (perfil === 'gestor') {
        return 'success';
    }

    return 'neutral';
}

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

    const canManageUsers = Boolean(auth.can?.manageUsers);

    const navItemClass = (isActive: boolean) =>
        cn(
            'flex items-center justify-between rounded-2xl px-3.5 py-2.5 text-sm font-medium transition-all duration-150',
            isActive
                ? 'bg-sky-500/12 text-sky-700 shadow-[inset_0_1px_0_0_rgba(255,255,255,0.65)] ring-1 ring-sky-500/20 dark:bg-sky-400/14 dark:text-sky-300 dark:shadow-[inset_0_1px_0_0_rgba(255,255,255,0.12)] dark:ring-sky-400/25'
                : 'text-slate-600 hover:bg-slate-900/4 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/6 dark:hover:text-white',
        );

    const navigationContent = (
        <div className="flex h-full flex-col justify-between gap-6">
            <div className="space-y-6 overflow-y-auto pr-0.5">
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
                        className={navItemClass(activeNav === 'overview')}
                    >
                        <span className="flex items-center gap-3">
                            <LayersIcon className="h-4 w-4" />
                            <span>Visão Geral</span>
                        </span>
                    </Link>

                    {canManageUsers && (
                        <Link
                            href={usersIndex.url()}
                            prefetch
                            onClick={() => setMobileMenuOpen(false)}
                            className={navItemClass(activeNav === 'users')}
                        >
                            <span className="flex items-center gap-3">
                                <UsersIcon className="h-4 w-4" />
                                <span>Usuários & Perfis</span>
                            </span>
                            <GlassBadge tone="accent">Admin</GlassBadge>
                        </Link>
                    )}

                    <Link
                        href={settingsEdit.url()}
                        prefetch
                        onClick={() => setMobileMenuOpen(false)}
                        className={navItemClass(activeNav === 'settings')}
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

                    {stockModuleItems.map((module) =>
                        module.href ? (
                            <Link
                                key={module.key}
                                href={module.href}
                                prefetch
                                onClick={() => setMobileMenuOpen(false)}
                                className={navItemClass(
                                    activeNav === module.key,
                                )}
                            >
                                <span className="flex items-center gap-3">
                                    {module.icon}
                                    <span>{module.label}</span>
                                </span>
                            </Link>
                        ) : (
                            <div
                                key={module.key}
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
                        ),
                    )}
                </div>
            </div>

            <div className="glass-subtle space-y-3 rounded-2xl p-3.5">
                {auth.user ? (
                    <>
                        <div className="flex items-start justify-between gap-2">
                            <div className="min-w-0">
                                <p className="truncate text-xs font-semibold text-slate-900 dark:text-slate-100">
                                    {auth.user.name}
                                </p>
                                <p className="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                    {auth.user.email}
                                </p>
                            </div>
                            <GlassBadge
                                tone={resolveRoleTone(auth.user.perfil)}
                                dot
                            >
                                {auth.user.perfil_label ?? auth.user.perfil}
                            </GlassBadge>
                        </div>

                        <Form {...logout.form()}>
                            {({ processing }) => (
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-900/6 bg-white/55 px-3 py-1.5 text-xs font-medium text-slate-700 transition-colors hover:bg-rose-500/10 hover:text-rose-700 disabled:opacity-50 dark:border-white/8 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-rose-400/15 dark:hover:text-rose-300"
                                >
                                    <LogOutIcon className="h-3.5 w-3.5" />
                                    <span>
                                        {processing
                                            ? 'Encerrando...'
                                            : 'Encerrar Sessão'}
                                    </span>
                                </button>
                            )}
                        </Form>
                    </>
                ) : (
                    <div className="space-y-2.5">
                        <div className="flex items-center justify-between gap-2">
                            <div className="min-w-0">
                                <p className="truncate text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    Ambiente EstoqueApp
                                </p>
                                <p className="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                    Acesso como visitante
                                </p>
                            </div>
                            <GlassBadge tone="accent">v1.0</GlassBadge>
                        </div>

                        <Link
                            href={login.url()}
                            onClick={() => setMobileMenuOpen(false)}
                            className="flex w-full items-center justify-center gap-2 rounded-xl bg-sky-500/12 px-3 py-1.5 text-xs font-semibold text-sky-700 ring-1 ring-sky-500/20 transition-colors hover:bg-sky-500/18 dark:bg-sky-400/15 dark:text-sky-300 dark:ring-sky-400/25 dark:hover:bg-sky-400/22"
                        >
                            <LogInIcon className="h-3.5 w-3.5" />
                            <span>Entrar na Conta</span>
                        </Link>
                    </div>
                )}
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

                        <div className="flex items-center gap-2.5">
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

                    <main className="flex-1 space-y-6 pb-8">
                        <GlassFlashBanner />
                        {children}
                    </main>
                </div>
            </div>
        </div>
    );
}
