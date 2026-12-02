import type {
    ButtonHTMLAttributes,
    HTMLAttributes,
    InputHTMLAttributes,
    ReactNode,
} from 'react';
import { cn } from '@/lib/utils';

type GlassPanelProps = HTMLAttributes<HTMLDivElement> & {
    padding?: 'none' | 'sm' | 'md' | 'lg';
};

const panelPaddings = {
    none: '',
    sm: 'p-4 sm:p-5',
    md: 'p-5 sm:p-6',
    lg: 'p-6 sm:p-8',
} as const;

export function GlassPanel({
    padding = 'md',
    className,
    children,
    ...props
}: GlassPanelProps) {
    return (
        <div
            className={cn(
                'glass-panel rounded-3xl transition-colors duration-200',
                panelPaddings[padding],
                className,
            )}
            {...props}
        >
            {children}
        </div>
    );
}

type BadgeTone = 'neutral' | 'accent' | 'success' | 'warning' | 'danger';

type GlassBadgeProps = HTMLAttributes<HTMLSpanElement> & {
    tone?: BadgeTone;
    dot?: boolean;
};

const badgeStyles: Record<BadgeTone, string> = {
    neutral:
        'bg-slate-900/5 text-slate-700 ring-slate-900/10 dark:bg-white/8 dark:text-slate-300 dark:ring-white/12',
    accent: 'bg-sky-500/12 text-sky-700 ring-sky-500/22 dark:bg-sky-400/15 dark:text-sky-300 dark:ring-sky-400/25',
    success:
        'bg-emerald-500/12 text-emerald-700 ring-emerald-500/22 dark:bg-emerald-400/15 dark:text-emerald-300 dark:ring-emerald-400/25',
    warning:
        'bg-amber-500/12 text-amber-800 ring-amber-500/25 dark:bg-amber-400/15 dark:text-amber-300 dark:ring-amber-400/25',
    danger: 'bg-rose-500/12 text-rose-700 ring-rose-500/22 dark:bg-rose-400/15 dark:text-rose-300 dark:ring-rose-400/25',
};

const dotStyles: Record<BadgeTone, string> = {
    neutral: 'bg-slate-400 dark:bg-slate-400',
    accent: 'bg-sky-500 dark:bg-sky-400',
    success: 'bg-emerald-500 dark:bg-emerald-400',
    warning: 'bg-amber-500 dark:bg-amber-400',
    danger: 'bg-rose-500 dark:bg-rose-400',
};

export function GlassBadge({
    tone = 'neutral',
    dot = false,
    className,
    children,
    ...props
}: GlassBadgeProps) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 backdrop-blur-md ring-inset',
                badgeStyles[tone],
                className,
            )}
            {...props}
        >
            {dot && (
                <span
                    className={cn('h-1.5 w-1.5 rounded-full', dotStyles[tone])}
                    aria-hidden="true"
                />
            )}
            {children}
        </span>
    );
}

type ButtonVariant = 'primary' | 'secondary' | 'ghost';
type ButtonSize = 'sm' | 'md' | 'lg';

type GlassButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: ButtonVariant;
    size?: ButtonSize;
};

const buttonVariants: Record<ButtonVariant, string> = {
    primary:
        'bg-linear-to-b from-sky-500 to-blue-600 text-white shadow-[inset_0_1px_0_0_rgba(255,255,255,0.35),0_8px_20px_-6px_rgba(2,132,199,0.5)] ring-1 ring-sky-600/40 hover:from-sky-400 hover:to-blue-500 dark:from-sky-400 dark:to-blue-500 dark:text-slate-950 dark:ring-sky-300/40',
    secondary:
        'glass-subtle text-slate-800 hover:bg-white/75 dark:text-slate-100 dark:hover:bg-white/10',
    ghost: 'text-slate-600 hover:bg-slate-900/5 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/8 dark:hover:text-white',
};

const buttonSizes: Record<ButtonSize, string> = {
    sm: 'h-9 rounded-xl px-3.5 text-xs',
    md: 'h-10 rounded-2xl px-4 text-sm',
    lg: 'h-11 rounded-2xl px-5 text-sm',
};

export function GlassButton({
    variant = 'primary',
    size = 'md',
    className,
    type = 'button',
    children,
    ...props
}: GlassButtonProps) {
    return (
        <button
            type={type}
            className={cn(
                'inline-flex cursor-pointer items-center justify-center gap-2 font-medium transition-all duration-150 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50',
                buttonVariants[variant],
                buttonSizes[size],
                className,
            )}
            {...props}
        >
            {children}
        </button>
    );
}

type GlassInputProps = InputHTMLAttributes<HTMLInputElement> & {
    icon?: ReactNode;
};

export function GlassInput({ icon, className, ...props }: GlassInputProps) {
    return (
        <div className="relative flex items-center">
            {icon && (
                <span className="pointer-events-none absolute left-3.5 text-slate-400 dark:text-slate-500">
                    {icon}
                </span>
            )}
            <input
                className={cn(
                    'glass-subtle h-10 w-full rounded-2xl px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-sky-500/40 focus:outline-none dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-sky-400/40',
                    icon ? 'pl-10' : '',
                    className,
                )}
                {...props}
            />
        </div>
    );
}

type GlassStatCardProps = {
    label: string;
    value: string;
    detail: string;
    icon: ReactNode;
    badge?: {
        label: string;
        tone?: BadgeTone;
    };
};

export function GlassStatCard({
    label,
    value,
    detail,
    icon,
    badge,
}: GlassStatCardProps) {
    return (
        <GlassPanel
            padding="md"
            className="flex flex-col justify-between gap-4"
        >
            <div className="flex items-start justify-between gap-3">
                <div className="glass-subtle flex h-10 w-10 items-center justify-center rounded-2xl text-sky-600 dark:text-sky-400">
                    {icon}
                </div>
                {badge && (
                    <GlassBadge tone={badge.tone ?? 'neutral'} dot>
                        {badge.label}
                    </GlassBadge>
                )}
            </div>
            <div className="space-y-1">
                <p className="text-xs font-medium tracking-wide text-slate-500 uppercase dark:text-slate-400">
                    {label}
                </p>
                <p className="text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-slate-50">
                    {value}
                </p>
                <p className="text-xs text-slate-500 dark:text-slate-400">
                    {detail}
                </p>
            </div>
        </GlassPanel>
    );
}

export type SegmentedOption<T extends string> = {
    value: T;
    label: string;
    icon?: ReactNode;
};

type SegmentedControlProps<T extends string> = {
    options: ReadonlyArray<SegmentedOption<T>>;
    value: T;
    onChange: (value: T) => void;
    ariaLabel: string;
    disabled?: boolean;
};

export function SegmentedControl<T extends string>({
    options,
    value,
    onChange,
    ariaLabel,
    disabled = false,
}: SegmentedControlProps<T>) {
    return (
        <div
            role="radiogroup"
            aria-label={ariaLabel}
            className="glass-subtle inline-flex items-center gap-1 rounded-2xl p-1"
        >
            {options.map((option) => {
                const isSelected = option.value === value;

                return (
                    <button
                        key={option.value}
                        type="button"
                        role="radio"
                        aria-checked={isSelected}
                        disabled={disabled}
                        onClick={() => onChange(option.value)}
                        className={cn(
                            'inline-flex cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-medium transition-all duration-200 sm:text-sm',
                            isSelected
                                ? 'bg-white/92 text-slate-900 shadow-[0_2px_10px_-2px_rgba(15,23,42,0.12),inset_0_1px_0_0_rgba(255,255,255,0.95)] ring-1 ring-slate-900/6 dark:bg-white/14 dark:text-white dark:shadow-[0_4px_14px_-2px_rgba(0,0,0,0.45),inset_0_1px_0_0_rgba(255,255,255,0.2)] dark:ring-white/15'
                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-100',
                        )}
                    >
                        {option.icon}
                        <span>{option.label}</span>
                    </button>
                );
            })}
        </div>
    );
}
