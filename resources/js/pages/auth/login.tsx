import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { BrandLogo } from '@/components/brand-logo';
import {
    GlassBadge,
    GlassButton,
    GlassCheckbox,
    GlassField,
    GlassFlashBanner,
    GlassInput,
    GlassPanel,
} from '@/components/glass-ui';
import {
    LockIcon,
    LogInIcon,
    MailIcon,
    MoonIcon,
    ShieldCheckIcon,
    SunIcon,
} from '@/components/icons';
import { useAppearance } from '@/lib/appearance';
import { home } from '@/routes';
import { store as loginStore } from '@/routes/login';

export default function Login() {
    const { isDark, updateTheme } = useAppearance();

    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function handleSubmit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        form.post(loginStore.url(), {
            onFinish: () => form.reset('password'),
        });
    }

    return (
        <>
            <Head title="Entrar" />

            <div className="liquid-canvas flex min-h-screen flex-col justify-between p-4 text-slate-900 sm:p-6 lg:p-8 dark:text-slate-100">
                {/* Top Navigation Bar */}
                <header className="mx-auto flex w-full max-w-5xl items-center justify-between">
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
                        onClick={() => updateTheme(isDark ? 'light' : 'dark')}
                        className="glass-subtle inline-flex cursor-pointer items-center gap-2 rounded-2xl px-3.5 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-white/80 dark:text-slate-200 dark:hover:bg-white/10"
                    >
                        {isDark ? (
                            <>
                                <MoonIcon className="h-4 w-4 text-sky-400" />
                                <span>Tema Escuro</span>
                            </>
                        ) : (
                            <>
                                <SunIcon className="h-4 w-4 text-amber-500" />
                                <span>Tema Claro</span>
                            </>
                        )}
                    </button>
                </header>

                {/* Centered Liquid Glass Auth Card */}
                <main className="mx-auto my-8 w-full max-w-md space-y-4">
                    <GlassFlashBanner />

                    <GlassPanel
                        padding="lg"
                        className="relative overflow-hidden"
                    >
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute -top-20 -right-20 h-48 w-48 rounded-full bg-sky-400/15 blur-3xl dark:bg-sky-500/12"
                        />

                        <div className="relative space-y-6">
                            <div className="space-y-2">
                                <GlassBadge tone="accent">
                                    <ShieldCheckIcon className="h-3.5 w-3.5" />
                                    <span>Acesso Auditado</span>
                                </GlassBadge>
                                <h1 className="text-2xl font-semibold tracking-tight text-slate-900 dark:text-slate-50">
                                    Entrar no EstoqueApp
                                </h1>
                                <p className="text-xs leading-relaxed text-slate-500 sm:text-sm dark:text-slate-400">
                                    Identifique-se para consultar posições de
                                    saldo e registrar movimentações rastreáveis.
                                </p>
                            </div>

                            <form onSubmit={handleSubmit} className="space-y-4">
                                <GlassField
                                    id="login-email"
                                    label="E-mail corporativo"
                                    error={form.errors.email}
                                    required
                                >
                                    <GlassInput
                                        id="login-email"
                                        type="email"
                                        name="email"
                                        autoComplete="email"
                                        autoFocus
                                        required
                                        placeholder="operador@empresa.com.br"
                                        value={form.data.email}
                                        hasError={Boolean(form.errors.email)}
                                        onChange={(event) =>
                                            form.setData(
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                        icon={<MailIcon className="h-4 w-4" />}
                                    />
                                </GlassField>

                                <GlassField
                                    id="login-password"
                                    label="Senha de acesso"
                                    error={form.errors.password}
                                    required
                                >
                                    <GlassInput
                                        id="login-password"
                                        type="password"
                                        name="password"
                                        autoComplete="current-password"
                                        required
                                        placeholder="••••••••"
                                        value={form.data.password}
                                        hasError={Boolean(form.errors.password)}
                                        onChange={(event) =>
                                            form.setData(
                                                'password',
                                                event.target.value,
                                            )
                                        }
                                        icon={<LockIcon className="h-4 w-4" />}
                                    />
                                </GlassField>

                                <div className="pt-1">
                                    <GlassCheckbox
                                        id="login-remember"
                                        name="remember"
                                        checked={form.data.remember}
                                        onChange={(event) =>
                                            form.setData(
                                                'remember',
                                                event.target.checked,
                                            )
                                        }
                                        label="Manter sessão conectada neste dispositivo"
                                    />
                                </div>

                                <GlassButton
                                    type="submit"
                                    variant="primary"
                                    size="lg"
                                    disabled={form.processing}
                                    className="w-full"
                                >
                                    <LogInIcon className="h-4 w-4" />
                                    <span>
                                        {form.processing
                                            ? 'Autenticando...'
                                            : 'Acessar Plataforma'}
                                    </span>
                                </GlassButton>
                            </form>
                        </div>
                    </GlassPanel>
                </main>

                <footer className="mx-auto flex w-full max-w-5xl items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span>EstoqueApp · Controle de Estoque Multi-Segmento</span>
                    <Link
                        href={home.url()}
                        className="font-medium text-sky-600 hover:underline dark:text-sky-400"
                    >
                        Voltar à visão geral
                    </Link>
                </footer>
            </div>
        </>
    );
}
