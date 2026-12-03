import { Head, Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { BrandLogo } from '@/components/brand-logo';
import {
    GlassBadge,
    GlassButton,
    GlassField,
    GlassInput,
    GlassPanel,
    SegmentedControl,
} from '@/components/glass-ui';
import type { SegmentedOption } from '@/components/glass-ui';
import {
    CheckIcon,
    LockIcon,
    LogInIcon,
    MailIcon,
    MoonIcon,
    SparklesIcon,
    SunIcon,
    UserCircleIcon,
} from '@/components/icons';
import { AppLayout } from '@/layouts/app-layout';
import { useAppearance } from '@/lib/appearance';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import { update as updatePassword } from '@/routes/settings/password';
import { update as updateProfile } from '@/routes/settings/profile';
import type { User } from '@/types/auth';
import type { ThemeMode } from '@/types/theme';

type SettingsPageProps = {
    currentTheme: ThemeMode;
    availableThemes: ThemeMode[];
};

const themeOptions: ReadonlyArray<SegmentedOption<ThemeMode>> = [
    {
        value: 'light',
        label: 'Tema Claro',
        icon: <SunIcon className="h-4 w-4 text-amber-500" />,
    },
    {
        value: 'dark',
        label: 'Tema Escuro',
        icon: <MoonIcon className="h-4 w-4 text-sky-400" />,
    },
];

type ThemePreviewCardProps = {
    mode: ThemeMode;
    title: string;
    subtitle: string;
    selected: boolean;
    disabled: boolean;
    onSelect: (mode: ThemeMode) => void;
};

function ThemePreviewCard({
    mode,
    title,
    subtitle,
    selected,
    disabled,
    onSelect,
}: ThemePreviewCardProps) {
    const isPreviewDark = mode === 'dark';

    return (
        <button
            type="button"
            disabled={disabled}
            onClick={() => onSelect(mode)}
            aria-pressed={selected}
            className={cn(
                'group flex w-full cursor-pointer flex-col overflow-hidden rounded-3xl p-4 text-left transition-all duration-200 sm:p-5',
                selected
                    ? 'glass-panel ring-2 ring-sky-500 dark:ring-sky-400'
                    : 'glass-subtle hover:bg-white/65 dark:hover:bg-white/8',
            )}
        >
            {/* Miniature Liquid Glass Window Illustration */}
            <div
                className={cn(
                    'relative mb-4 h-40 w-full overflow-hidden rounded-2xl border p-3.5 transition-transform duration-200 group-hover:scale-[1.01]',
                    isPreviewDark
                        ? 'border-white/10 bg-[#060a12]'
                        : 'border-slate-900/8 bg-[#f2f5fb]',
                )}
            >
                <div
                    aria-hidden="true"
                    className={cn(
                        'pointer-events-none absolute -top-10 -left-8 h-28 w-28 rounded-full blur-2xl',
                        isPreviewDark ? 'bg-sky-500/25' : 'bg-sky-400/30',
                    )}
                />
                <div
                    aria-hidden="true"
                    className={cn(
                        'pointer-events-none absolute -right-8 -bottom-10 h-28 w-28 rounded-full blur-2xl',
                        isPreviewDark ? 'bg-indigo-500/20' : 'bg-indigo-400/22',
                    )}
                />

                <div className="relative flex h-full gap-2.5">
                    {/* Mini Glass Sidebar */}
                    <div
                        className={cn(
                            'flex w-1/4 flex-col justify-between rounded-xl border p-2 backdrop-blur-md',
                            isPreviewDark
                                ? 'border-white/12 bg-slate-900/65 shadow-[inset_0_1px_0_0_rgba(255,255,255,0.16)]'
                                : 'border-white/85 bg-white/75 shadow-[inset_0_1px_0_0_rgba(255,255,255,0.95)]',
                        )}
                    >
                        <div className="space-y-1.5">
                            <div className="h-2.5 w-8 rounded-full bg-sky-500/80" />
                            <div
                                className={cn(
                                    'h-2 w-full rounded-full',
                                    isPreviewDark
                                        ? 'bg-white/20'
                                        : 'bg-slate-900/12',
                                )}
                            />
                            <div
                                className={cn(
                                    'h-2 w-4/5 rounded-full',
                                    isPreviewDark
                                        ? 'bg-white/10'
                                        : 'bg-slate-900/8',
                                )}
                            />
                        </div>
                        <div
                            className={cn(
                                'h-2 w-2/3 rounded-full',
                                isPreviewDark
                                    ? 'bg-white/12'
                                    : 'bg-slate-900/10',
                            )}
                        />
                    </div>

                    {/* Mini Glass Workspace */}
                    <div className="flex flex-1 flex-col gap-2.5">
                        <div
                            className={cn(
                                'flex h-7 items-center justify-between rounded-xl border px-2.5 backdrop-blur-md',
                                isPreviewDark
                                    ? 'border-white/12 bg-slate-900/65'
                                    : 'border-white/85 bg-white/75',
                            )}
                        >
                            <div
                                className={cn(
                                    'h-2 w-16 rounded-full',
                                    isPreviewDark
                                        ? 'bg-white/25'
                                        : 'bg-slate-900/18',
                                )}
                            />
                            <div className="h-3 w-8 rounded-full bg-sky-500/25 ring-1 ring-sky-400/40" />
                        </div>

                        <div className="grid flex-1 grid-cols-2 gap-2.5">
                            <div
                                className={cn(
                                    'flex flex-col justify-between rounded-xl border p-2.5 backdrop-blur-md',
                                    isPreviewDark
                                        ? 'border-white/10 bg-slate-900/55'
                                        : 'border-white/80 bg-white/68',
                                )}
                            >
                                <div className="h-2.5 w-2.5 rounded-md bg-emerald-400/80" />
                                <div className="space-y-1">
                                    <div
                                        className={cn(
                                            'h-3 w-12 rounded-full',
                                            isPreviewDark
                                                ? 'bg-white/30'
                                                : 'bg-slate-900/22',
                                        )}
                                    />
                                    <div
                                        className={cn(
                                            'h-1.5 w-16 rounded-full',
                                            isPreviewDark
                                                ? 'bg-white/12'
                                                : 'bg-slate-900/10',
                                        )}
                                    />
                                </div>
                            </div>

                            <div
                                className={cn(
                                    'flex flex-col justify-between rounded-xl border p-2.5 backdrop-blur-md',
                                    isPreviewDark
                                        ? 'border-white/10 bg-slate-900/55'
                                        : 'border-white/80 bg-white/68',
                                )}
                            >
                                <div className="h-2.5 w-2.5 rounded-md bg-sky-400/80" />
                                <div className="space-y-1">
                                    <div
                                        className={cn(
                                            'h-3 w-10 rounded-full',
                                            isPreviewDark
                                                ? 'bg-white/30'
                                                : 'bg-slate-900/22',
                                        )}
                                    />
                                    <div
                                        className={cn(
                                            'h-1.5 w-14 rounded-full',
                                            isPreviewDark
                                                ? 'bg-white/12'
                                                : 'bg-slate-900/10',
                                        )}
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Label & Active State */}
            <div className="flex w-full items-start justify-between gap-3">
                <div className="space-y-1">
                    <div className="flex items-center gap-2">
                        {isPreviewDark ? (
                            <MoonIcon className="h-4 w-4 text-sky-500 dark:text-sky-400" />
                        ) : (
                            <SunIcon className="h-4 w-4 text-amber-500" />
                        )}
                        <span className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {title}
                        </span>
                    </div>
                    <p className="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                        {subtitle}
                    </p>
                </div>

                <span
                    className={cn(
                        'flex h-6 w-6 shrink-0 items-center justify-center rounded-full transition-colors',
                        selected
                            ? 'bg-sky-500 text-white dark:bg-sky-400 dark:text-slate-950'
                            : 'border border-slate-300/80 bg-white/50 dark:border-white/15 dark:bg-white/5',
                    )}
                >
                    {selected && <CheckIcon className="h-3.5 w-3.5" />}
                </span>
            </div>
        </button>
    );
}

function ProfileAndSecuritySection({ user }: { user: User }) {
    const profileForm = useForm({
        name: user.name,
        email: user.email,
    });

    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function submitProfile(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        profileForm.patch(updateProfile.url(), {
            preserveScroll: true,
        });
    }

    function submitPassword(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        passwordForm.patch(updatePassword.url(), {
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
            onError: () =>
                passwordForm.reset('password', 'password_confirmation'),
        });
    }

    return (
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <GlassPanel padding="lg" className="space-y-5">
                <div className="flex items-start justify-between gap-3">
                    <div className="space-y-1">
                        <div className="flex items-center gap-2">
                            <UserCircleIcon className="h-4 w-4 text-sky-500 dark:text-sky-400" />
                            <h2 className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg dark:text-slate-50">
                                Meu Perfil
                            </h2>
                        </div>
                        <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                            Atualize seu nome de identificação e endereço de
                            e-mail usados na auditoria de movimentações.
                        </p>
                    </div>

                    <GlassBadge tone="accent" dot>
                        {user.perfil_label ?? user.perfil}
                    </GlassBadge>
                </div>

                <form onSubmit={submitProfile} className="space-y-4">
                    <GlassField
                        id="profile-name"
                        label="Nome completo"
                        error={profileForm.errors.name}
                        required
                    >
                        <GlassInput
                            id="profile-name"
                            type="text"
                            name="name"
                            required
                            value={profileForm.data.name}
                            hasError={Boolean(profileForm.errors.name)}
                            onChange={(event) =>
                                profileForm.setData('name', event.target.value)
                            }
                            icon={<UserCircleIcon className="h-4 w-4" />}
                        />
                    </GlassField>

                    <GlassField
                        id="profile-email"
                        label="E-mail de acesso"
                        error={profileForm.errors.email}
                        required
                    >
                        <GlassInput
                            id="profile-email"
                            type="email"
                            name="email"
                            required
                            value={profileForm.data.email}
                            hasError={Boolean(profileForm.errors.email)}
                            onChange={(event) =>
                                profileForm.setData('email', event.target.value)
                            }
                            icon={<MailIcon className="h-4 w-4" />}
                        />
                    </GlassField>

                    <div className="flex items-center justify-end pt-1">
                        <GlassButton
                            type="submit"
                            variant="primary"
                            disabled={profileForm.processing}
                        >
                            <span>
                                {profileForm.processing
                                    ? 'Salvando...'
                                    : 'Salvar Perfil'}
                            </span>
                        </GlassButton>
                    </div>
                </form>
            </GlassPanel>

            <GlassPanel padding="lg" className="space-y-5">
                <div className="space-y-1">
                    <div className="flex items-center gap-2">
                        <LockIcon className="h-4 w-4 text-sky-500 dark:text-sky-400" />
                        <h2 className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg dark:text-slate-50">
                            Segurança e Senha
                        </h2>
                    </div>
                    <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                        Utilize uma senha forte com no mínimo 8 caracteres para
                        proteger suas credenciais operacionais.
                    </p>
                </div>

                <form onSubmit={submitPassword} className="space-y-4">
                    <GlassField
                        id="current-password"
                        label="Senha atual"
                        error={passwordForm.errors.current_password}
                        required
                    >
                        <GlassInput
                            id="current-password"
                            type="password"
                            name="current_password"
                            autoComplete="current-password"
                            required
                            value={passwordForm.data.current_password}
                            hasError={Boolean(
                                passwordForm.errors.current_password,
                            )}
                            onChange={(event) =>
                                passwordForm.setData(
                                    'current_password',
                                    event.target.value,
                                )
                            }
                            icon={<LockIcon className="h-4 w-4" />}
                        />
                    </GlassField>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <GlassField
                            id="new-password"
                            label="Nova senha"
                            error={passwordForm.errors.password}
                            required
                        >
                            <GlassInput
                                id="new-password"
                                type="password"
                                name="password"
                                autoComplete="new-password"
                                required
                                value={passwordForm.data.password}
                                hasError={Boolean(passwordForm.errors.password)}
                                onChange={(event) =>
                                    passwordForm.setData(
                                        'password',
                                        event.target.value,
                                    )
                                }
                            />
                        </GlassField>

                        <GlassField
                            id="confirm-password"
                            label="Confirmar nova senha"
                            required
                        >
                            <GlassInput
                                id="confirm-password"
                                type="password"
                                name="password_confirmation"
                                autoComplete="new-password"
                                required
                                value={passwordForm.data.password_confirmation}
                                onChange={(event) =>
                                    passwordForm.setData(
                                        'password_confirmation',
                                        event.target.value,
                                    )
                                }
                            />
                        </GlassField>
                    </div>

                    <div className="flex items-center justify-end pt-1">
                        <GlassButton
                            type="submit"
                            variant="primary"
                            disabled={passwordForm.processing}
                        >
                            <span>
                                {passwordForm.processing
                                    ? 'Atualizando...'
                                    : 'Atualizar Senha'}
                            </span>
                        </GlassButton>
                    </div>
                </form>
            </GlassPanel>
        </div>
    );
}

export default function SettingsIndex({ currentTheme }: SettingsPageProps) {
    const { auth, errors } = usePage<{
        errors: { theme?: string };
    }>().props;
    const { theme, isSaving, lastSavedTheme, updateTheme } = useAppearance();
    const activeTheme: ThemeMode = theme ?? currentTheme;

    return (
        <>
            <Head title="Configurações" />

            <AppLayout
                activeNav="settings"
                title="Configurações"
                subtitle="Gerencie seu perfil, senha de acesso e aparência Liquid Glass do EstoqueApp."
            >
                {/* Profile & Password Section */}
                {auth.user ? (
                    <ProfileAndSecuritySection user={auth.user} />
                ) : (
                    <GlassPanel
                        padding="md"
                        className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
                    >
                        <div className="space-y-1">
                            <h2 className="text-sm font-semibold text-slate-900 sm:text-base dark:text-slate-100">
                                Meu Perfil e Senha
                            </h2>
                            <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                Autentique-se com sua conta de operador para
                                atualizar dados pessoais e credenciais de
                                segurança.
                            </p>
                        </div>

                        <Link href={login.url()} className="shrink-0">
                            <GlassButton variant="secondary" size="md">
                                <LogInIcon className="h-4 w-4" />
                                <span>Entrar na Conta</span>
                            </GlassButton>
                        </Link>
                    </GlassPanel>
                )}

                {/* Appearance Selector Section */}
                <GlassPanel padding="lg" className="space-y-6">
                    <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <div className="space-y-1">
                            <div className="flex items-center gap-2">
                                <h2 className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg dark:text-slate-50">
                                    Aparência da Interface
                                </h2>
                                <GlassBadge
                                    tone={isSaving ? 'neutral' : 'accent'}
                                    dot
                                >
                                    {isSaving
                                        ? 'Sincronizando...'
                                        : activeTheme === 'dark'
                                          ? 'Tema Escuro ativo'
                                          : 'Tema Claro ativo'}
                                </GlassBadge>
                            </div>
                            <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                Escolha entre o modo claro luminoso ou o modo
                                escuro profundo. Sua preferência é aplicada
                                instantaneamente e mantida nos próximos acessos.
                            </p>
                        </div>

                        <SegmentedControl
                            ariaLabel="Selecionar tema da interface"
                            options={themeOptions}
                            value={activeTheme}
                            disabled={isSaving}
                            onChange={updateTheme}
                        />
                    </div>

                    {errors?.theme && (
                        <div
                            role="alert"
                            className="rounded-2xl border border-rose-500/25 bg-rose-500/10 px-4 py-3 text-xs font-medium text-rose-700 dark:text-rose-300"
                        >
                            {errors.theme}
                        </div>
                    )}

                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <ThemePreviewCard
                            mode="light"
                            title="Tema Claro (Alabaster Glass)"
                            subtitle="Superfícies translúcidas luminosas sobre tela perolada suave, ideal para ambientes claros."
                            selected={activeTheme === 'light'}
                            disabled={isSaving}
                            onSelect={updateTheme}
                        />
                        <ThemePreviewCard
                            mode="dark"
                            title="Tema Escuro (Obsidian Glass)"
                            subtitle="Vidro fumê profundo com bordas especulares sutis para máximo conforto visual."
                            selected={activeTheme === 'dark'}
                            disabled={isSaving}
                            onSelect={updateTheme}
                        />
                    </div>

                    {lastSavedTheme && !isSaving && (
                        <p className="text-xs text-emerald-600 dark:text-emerald-400">
                            Preferência salva com sucesso para o{' '}
                            <strong>
                                {lastSavedTheme === 'dark'
                                    ? 'Tema Escuro'
                                    : 'Tema Claro'}
                            </strong>
                            .
                        </p>
                    )}
                </GlassPanel>

                {/* Brand & Liquid Glass Design System Specimen */}
                <GlassPanel padding="lg" className="space-y-6">
                    <div className="flex flex-col justify-between gap-4 border-b border-slate-900/6 pb-5 sm:flex-row sm:items-center dark:border-white/8">
                        <div className="space-y-1">
                            <div className="flex items-center gap-2">
                                <SparklesIcon className="h-4 w-4 text-sky-500 dark:text-sky-400" />
                                <h2 className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg dark:text-slate-50">
                                    Identidade Visual — EstoqueApp
                                </h2>
                            </div>
                            <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                Especificação dos materiais ópticos, marca e
                                componentes semânticos do sistema.
                            </p>
                        </div>

                        <BrandLogo
                            size="lg"
                            subtitle="Sistema de Gestão de Estoque"
                        />
                    </div>

                    {/* Optical Glass Layers */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div className="glass-nav rounded-2xl p-4">
                            <p className="text-xs font-semibold text-slate-900 dark:text-slate-100">
                                Camada Flutuante (Nav)
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Desfoque intenso (28px) e saturação 190% para
                                barras fixas e navegação lateral.
                            </p>
                        </div>

                        <div className="glass-panel rounded-2xl p-4">
                            <p className="text-xs font-semibold text-slate-900 dark:text-slate-100">
                                Superfície Principal (Panel)
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Vidro translúcido intermediário com reflexo
                                superior interno para cartões e painéis.
                            </p>
                        </div>

                        <div className="glass-subtle rounded-2xl p-4">
                            <p className="text-xs font-semibold text-slate-900 dark:text-slate-100">
                                Contêiner Sutil (Subtle)
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Camada aninhada leve para campos de busca,
                                tabelas e seletores segmentados.
                            </p>
                        </div>
                    </div>

                    {/* Semantic Controls & Badges */}
                    <div className="flex flex-col justify-between gap-4 pt-1 lg:flex-row lg:items-center">
                        <div className="flex flex-wrap items-center gap-2">
                            <GlassBadge tone="success" dot>
                                Saldo Normal
                            </GlassBadge>
                            <GlassBadge tone="accent" dot>
                                Reserva Ativa
                            </GlassBadge>
                            <GlassBadge tone="warning" dot>
                                Estoque Mínimo
                            </GlassBadge>
                            <GlassBadge tone="danger" dot>
                                Bloqueio Fiscal
                            </GlassBadge>
                        </div>

                        <div className="flex flex-wrap items-center gap-2.5">
                            <GlassButton variant="primary" size="sm">
                                Ação Principal
                            </GlassButton>
                            <GlassButton variant="secondary" size="sm">
                                Secundária
                            </GlassButton>
                            <GlassButton variant="ghost" size="sm">
                                Ação Sutil
                            </GlassButton>
                        </div>
                    </div>
                </GlassPanel>
            </AppLayout>
        </>
    );
}
