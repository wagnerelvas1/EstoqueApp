import { Link, usePage } from '@inertiajs/react';
import type {
    ButtonHTMLAttributes,
    HTMLAttributes,
    InputHTMLAttributes,
    ReactNode,
    SelectHTMLAttributes,
    TextareaHTMLAttributes,
} from 'react';
import { useEffect, useId, useRef, useState } from 'react';
import {
    AlertTriangleIcon,
    CheckIcon,
    ChevronDownIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    InboxIcon,
    XIcon,
} from '@/components/icons';
import { formatInteger } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import type { PaginatedData } from '@/types/pagination';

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

export type BadgeTone = 'neutral' | 'accent' | 'success' | 'warning' | 'danger';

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

type ButtonVariant = 'primary' | 'secondary' | 'ghost' | 'danger';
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
    danger: 'bg-linear-to-b from-rose-500 to-rose-600 text-white shadow-[inset_0_1px_0_0_rgba(255,255,255,0.3),0_8px_20px_-6px_rgba(225,29,72,0.45)] ring-1 ring-rose-600/40 hover:from-rose-400 hover:to-rose-500 dark:from-rose-500 dark:to-rose-600 dark:text-white',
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

type GlassFieldProps = {
    id?: string;
    label: string;
    hint?: string;
    error?: string;
    required?: boolean;
    className?: string;
    children: ReactNode;
};

export function GlassField({
    id,
    label,
    hint,
    error,
    required = false,
    className,
    children,
}: GlassFieldProps) {
    return (
        <div className={cn('space-y-1.5', className)}>
            <label
                htmlFor={id}
                className="flex items-center gap-1 text-xs font-semibold tracking-wide text-slate-700 dark:text-slate-200"
            >
                <span>{label}</span>
                {required && (
                    <span
                        className="text-rose-500 dark:text-rose-400"
                        aria-hidden="true"
                    >
                        *
                    </span>
                )}
            </label>
            {children}
            {hint && !error && (
                <p className="text-xs text-slate-500 dark:text-slate-400">
                    {hint}
                </p>
            )}
            {error && (
                <p
                    role="alert"
                    className="text-xs font-medium text-rose-600 dark:text-rose-400"
                >
                    {error}
                </p>
            )}
        </div>
    );
}

type GlassInputProps = InputHTMLAttributes<HTMLInputElement> & {
    icon?: ReactNode;
    hasError?: boolean;
};

export function GlassInput({
    icon,
    hasError = false,
    className,
    ...props
}: GlassInputProps) {
    return (
        <div className="relative flex items-center">
            {icon && (
                <span className="pointer-events-none absolute left-3.5 text-slate-400 dark:text-slate-500">
                    {icon}
                </span>
            )}
            <input
                aria-invalid={hasError || undefined}
                className={cn(
                    'glass-subtle h-10 w-full rounded-2xl px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-sky-500/40 focus:outline-none dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-sky-400/40',
                    icon ? 'pl-10' : '',
                    hasError
                        ? 'ring-1 ring-rose-500/50 focus:ring-rose-500/50 dark:ring-rose-400/50'
                        : '',
                    className,
                )}
                {...props}
            />
        </div>
    );
}

type GlassSelectProps = SelectHTMLAttributes<HTMLSelectElement> & {
    hasError?: boolean;
};

export function GlassSelect({
    hasError = false,
    className,
    children,
    ...props
}: GlassSelectProps) {
    return (
        <div className="relative flex items-center">
            <select
                aria-invalid={hasError || undefined}
                className={cn(
                    'glass-subtle h-10 w-full appearance-none rounded-2xl px-3.5 pr-9 text-sm text-slate-900 focus:ring-2 focus:ring-sky-500/40 focus:outline-none dark:text-slate-100 dark:focus:ring-sky-400/40 [&>option]:bg-white [&>option]:text-slate-900 dark:[&>option]:bg-slate-900 dark:[&>option]:text-slate-100',
                    hasError
                        ? 'ring-1 ring-rose-500/50 focus:ring-rose-500/50 dark:ring-rose-400/50'
                        : '',
                    className,
                )}
                {...props}
            >
                {children}
            </select>
            <ChevronDownIcon className="pointer-events-none absolute right-3.5 h-4 w-4 text-slate-400 dark:text-slate-500" />
        </div>
    );
}

type GlassTextareaProps = TextareaHTMLAttributes<HTMLTextAreaElement> & {
    hasError?: boolean;
};

export function GlassTextarea({
    hasError = false,
    className,
    ...props
}: GlassTextareaProps) {
    return (
        <textarea
            aria-invalid={hasError || undefined}
            className={cn(
                'glass-subtle min-h-24 w-full rounded-2xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-2 focus:ring-sky-500/40 focus:outline-none dark:text-slate-100 dark:placeholder:text-slate-500 dark:focus:ring-sky-400/40',
                hasError
                    ? 'ring-1 ring-rose-500/50 focus:ring-rose-500/50 dark:ring-rose-400/50'
                    : '',
                className,
            )}
            {...props}
        />
    );
}

type GlassSwitchProps = {
    id?: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    label: string;
    description?: string;
    disabled?: boolean;
    className?: string;
};

export function GlassSwitch({
    id,
    checked,
    onChange,
    label,
    description,
    disabled = false,
    className,
}: GlassSwitchProps) {
    const generatedId = useId();
    const switchId = id ?? generatedId;

    return (
        <div
            className={cn(
                'glass-subtle flex items-center justify-between gap-4 rounded-2xl px-4 py-3',
                disabled ? 'opacity-60' : '',
                className,
            )}
        >
            <div className="space-y-0.5">
                <label
                    htmlFor={switchId}
                    className="cursor-pointer text-sm font-medium text-slate-900 dark:text-slate-100"
                >
                    {label}
                </label>
                {description && (
                    <p className="text-xs text-slate-500 dark:text-slate-400">
                        {description}
                    </p>
                )}
            </div>

            <button
                id={switchId}
                type="button"
                role="switch"
                aria-checked={checked}
                disabled={disabled}
                onClick={() => onChange(!checked)}
                className={cn(
                    'relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full p-0.5 transition-colors duration-200 focus:ring-2 focus:ring-sky-500/40 focus:outline-none disabled:cursor-not-allowed',
                    checked
                        ? 'bg-sky-500 dark:bg-sky-400'
                        : 'bg-slate-300/80 dark:bg-white/15',
                )}
            >
                <span
                    aria-hidden="true"
                    className={cn(
                        'h-5 w-5 rounded-full bg-white shadow-xs transition-transform duration-200 dark:bg-slate-950',
                        checked ? 'translate-x-5' : 'translate-x-0',
                    )}
                />
            </button>
        </div>
    );
}

type GlassCheckboxProps = Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'type'
> & {
    label: string;
    description?: string;
};

export function GlassCheckbox({
    id,
    checked,
    label,
    description,
    className,
    ...props
}: GlassCheckboxProps) {
    const generatedId = useId();
    const inputId = id ?? generatedId;

    return (
        <label
            htmlFor={inputId}
            className={cn(
                'inline-flex cursor-pointer items-start gap-2.5 select-none',
                props.disabled ? 'cursor-not-allowed opacity-60' : '',
                className,
            )}
        >
            <span className="relative mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center">
                <input
                    id={inputId}
                    type="checkbox"
                    checked={checked}
                    className="peer sr-only"
                    {...props}
                />
                <span className="glass-subtle flex h-5 w-5 items-center justify-center rounded-lg border border-slate-300/80 transition-colors peer-checked:border-sky-500 peer-checked:bg-sky-500 peer-focus-visible:ring-2 peer-focus-visible:ring-sky-500/40 dark:border-white/15 dark:peer-checked:border-sky-400 dark:peer-checked:bg-sky-400">
                    <CheckIcon
                        className={cn(
                            'h-3.5 w-3.5 text-white transition-opacity dark:text-slate-950',
                            checked ? 'opacity-100' : 'opacity-0',
                        )}
                    />
                </span>
            </span>
            <span className="space-y-0.5">
                <span className="block text-sm font-medium text-slate-800 dark:text-slate-200">
                    {label}
                </span>
                {description && (
                    <span className="block text-xs text-slate-500 dark:text-slate-400">
                        {description}
                    </span>
                )}
            </span>
        </label>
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

function useDialogAccessibility(
    open: boolean,
    onClose: () => void,
    panelRef: React.RefObject<HTMLDivElement | null>,
) {
    useEffect(() => {
        if (!open) {
            return;
        }

        const previousActive =
            document.activeElement instanceof HTMLElement
                ? document.activeElement
                : null;
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const focusable = panelRef.current?.querySelector<HTMLElement>(
            'input:not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])',
        );
        (focusable ?? panelRef.current)?.focus();

        function handleKeyDown(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                event.stopPropagation();
                onClose();
            }
        }

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', handleKeyDown);
            previousActive?.focus();
        };
    }, [open, onClose, panelRef]);
}

type ModalSize = 'sm' | 'md' | 'lg';

const modalSizes: Record<ModalSize, string> = {
    sm: 'max-w-md',
    md: 'max-w-lg',
    lg: 'max-w-2xl',
};

type GlassModalProps = {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: string;
    size?: ModalSize;
    footer?: ReactNode;
    children: ReactNode;
};

export function GlassModal({
    open,
    onClose,
    title,
    description,
    size = 'md',
    footer,
    children,
}: GlassModalProps) {
    const titleId = useId();
    const panelRef = useRef<HTMLDivElement | null>(null);
    useDialogAccessibility(open, onClose, panelRef);

    if (!open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4 sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby={titleId}
        >
            <div
                className="fixed inset-0 bg-slate-950/40 backdrop-blur-xs transition-opacity"
                onClick={onClose}
                aria-hidden="true"
            />
            <div
                ref={panelRef}
                tabIndex={-1}
                className={cn(
                    'glass-nav relative z-10 w-full rounded-3xl p-6 focus:outline-none sm:p-7',
                    modalSizes[size],
                )}
            >
                <div className="flex items-start justify-between gap-4 border-b border-slate-900/6 pb-4 dark:border-white/8">
                    <div className="space-y-1">
                        <h2
                            id={titleId}
                            className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg dark:text-slate-50"
                        >
                            {title}
                        </h2>
                        {description && (
                            <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                {description}
                            </p>
                        )}
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Fechar janela"
                        className="glass-subtle flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                    >
                        <XIcon className="h-4 w-4" />
                    </button>
                </div>

                <div className="mt-5">{children}</div>

                {footer && (
                    <div className="mt-6 flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-900/6 pt-4 dark:border-white/8">
                        {footer}
                    </div>
                )}
            </div>
        </div>
    );
}

type GlassDrawerProps = {
    open: boolean;
    onClose: () => void;
    title: string;
    description?: string;
    footer?: ReactNode;
    children: ReactNode;
};

export function GlassDrawer({
    open,
    onClose,
    title,
    description,
    footer,
    children,
}: GlassDrawerProps) {
    const titleId = useId();
    const panelRef = useRef<HTMLDivElement | null>(null);
    useDialogAccessibility(open, onClose, panelRef);

    if (!open) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-50 flex justify-end"
            role="dialog"
            aria-modal="true"
            aria-labelledby={titleId}
        >
            <div
                className="fixed inset-0 bg-slate-950/40 backdrop-blur-xs"
                onClick={onClose}
                aria-hidden="true"
            />
            <div
                ref={panelRef}
                tabIndex={-1}
                className="glass-nav relative z-10 flex h-full w-full max-w-lg flex-col justify-between p-6 focus:outline-none sm:p-7"
            >
                <div className="flex items-start justify-between gap-4 border-b border-slate-900/6 pb-4 dark:border-white/8">
                    <div className="space-y-1">
                        <h2
                            id={titleId}
                            className="text-base font-semibold tracking-tight text-slate-900 sm:text-lg dark:text-slate-50"
                        >
                            {title}
                        </h2>
                        {description && (
                            <p className="text-xs text-slate-500 sm:text-sm dark:text-slate-400">
                                {description}
                            </p>
                        )}
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Fechar painel lateral"
                        className="glass-subtle flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                    >
                        <XIcon className="h-4 w-4" />
                    </button>
                </div>

                <div className="my-5 flex-1 overflow-y-auto pr-1">
                    {children}
                </div>

                {footer && (
                    <div className="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-900/6 pt-4 dark:border-white/8">
                        {footer}
                    </div>
                )}
            </div>
        </div>
    );
}

export type GlassTableColumn<T> = {
    key: string;
    header: string;
    align?: 'left' | 'center' | 'right';
    tabular?: boolean;
    className?: string;
    render: (row: T) => ReactNode;
};

type GlassTableProps<T> = {
    columns: ReadonlyArray<GlassTableColumn<T>>;
    rows: ReadonlyArray<T>;
    getRowKey: (row: T) => string | number;
    emptyState?: ReactNode;
};

const alignClasses = {
    left: 'text-left',
    center: 'text-center',
    right: 'text-right',
} as const;

export function GlassTable<T>({
    columns,
    rows,
    getRowKey,
    emptyState,
}: GlassTableProps<T>) {
    if (rows.length === 0 && emptyState) {
        return <>{emptyState}</>;
    }

    return (
        <div className="glass-subtle overflow-hidden rounded-2xl">
            <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                    <thead>
                        <tr className="border-b border-slate-900/6 text-xs font-medium tracking-wider text-slate-500 uppercase dark:border-white/8 dark:text-slate-400">
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    className={cn(
                                        'px-4 py-3.5',
                                        alignClasses[column.align ?? 'left'],
                                        column.className,
                                    )}
                                >
                                    {column.header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-900/5 dark:divide-white/6">
                        {rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={columns.length}
                                    className="px-4 py-8 text-center text-sm text-slate-500 dark:text-slate-400"
                                >
                                    Nenhum registro encontrado.
                                </td>
                            </tr>
                        ) : (
                            rows.map((row) => (
                                <tr
                                    key={getRowKey(row)}
                                    className="transition-colors hover:bg-white/45 dark:hover:bg-white/4"
                                >
                                    {columns.map((column) => (
                                        <td
                                            key={column.key}
                                            className={cn(
                                                'px-4 py-3.5',
                                                alignClasses[
                                                    column.align ?? 'left'
                                                ],
                                                column.tabular
                                                    ? 'tabular-nums'
                                                    : '',
                                                column.className,
                                            )}
                                        >
                                            {column.render(row)}
                                        </td>
                                    ))}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

type GlassPaginationProps<T> = {
    meta: PaginatedData<T>;
};

function normalizePageLabel(label: string): string {
    return label
        .replace(/&laquo;/g, '')
        .replace(/&raquo;/g, '')
        .replace(/Previous/gi, 'Anterior')
        .replace(/Next/gi, 'Próxima')
        .trim();
}

export function GlassPagination<T>({ meta }: GlassPaginationProps<T>) {
    if (meta.total === 0) {
        return null;
    }

    return (
        <div className="flex flex-col items-center justify-between gap-3 pt-2 sm:flex-row">
            <p className="text-xs text-slate-500 tabular-nums dark:text-slate-400">
                Mostrando{' '}
                <strong className="font-semibold text-slate-700 dark:text-slate-200">
                    {formatInteger(meta.from ?? 0)}
                </strong>{' '}
                a{' '}
                <strong className="font-semibold text-slate-700 dark:text-slate-200">
                    {formatInteger(meta.to ?? 0)}
                </strong>{' '}
                de{' '}
                <strong className="font-semibold text-slate-700 dark:text-slate-200">
                    {formatInteger(meta.total)}
                </strong>{' '}
                registros
            </p>

            {meta.last_page > 1 && (
                <nav
                    aria-label="Paginação de registros"
                    className="flex flex-wrap items-center gap-1"
                >
                    {meta.links.map((link, index) => {
                        const isPrevious = index === 0;
                        const isNext = index === meta.links.length - 1;
                        const cleanedLabel = normalizePageLabel(link.label);

                        const content = isPrevious ? (
                            <span className="inline-flex items-center gap-1">
                                <ChevronLeftIcon className="h-3.5 w-3.5" />
                                <span className="hidden sm:inline">
                                    Anterior
                                </span>
                            </span>
                        ) : isNext ? (
                            <span className="inline-flex items-center gap-1">
                                <span className="hidden sm:inline">
                                    Próxima
                                </span>
                                <ChevronRightIcon className="h-3.5 w-3.5" />
                            </span>
                        ) : (
                            <span>{cleanedLabel}</span>
                        );

                        const sharedClass = cn(
                            'inline-flex h-8 min-w-8 items-center justify-center rounded-xl px-2.5 text-xs font-medium tabular-nums transition-colors',
                            link.active
                                ? 'bg-sky-500 text-white shadow-xs dark:bg-sky-400 dark:text-slate-950'
                                : link.url
                                  ? 'glass-subtle text-slate-700 hover:bg-white/80 dark:text-slate-200 dark:hover:bg-white/10'
                                  : 'text-slate-400 opacity-50 dark:text-slate-600',
                        );

                        if (!link.url) {
                            return (
                                <span
                                    key={`${link.label}-${index}`}
                                    aria-disabled="true"
                                    className={sharedClass}
                                >
                                    {content}
                                </span>
                            );
                        }

                        return (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                preserveScroll
                                preserveState
                                aria-current={link.active ? 'page' : undefined}
                                className={sharedClass}
                            >
                                {content}
                            </Link>
                        );
                    })}
                </nav>
            )}
        </div>
    );
}

type GlassEmptyStateProps = {
    icon?: ReactNode;
    title: string;
    description: string;
    action?: ReactNode;
};

export function GlassEmptyState({
    icon,
    title,
    description,
    action,
}: GlassEmptyStateProps) {
    return (
        <div className="glass-subtle flex flex-col items-center justify-center gap-3 rounded-2xl px-6 py-12 text-center">
            <div className="glass-panel flex h-12 w-12 items-center justify-center rounded-2xl text-sky-600 dark:text-sky-400">
                {icon ?? <InboxIcon className="h-5 w-5" />}
            </div>
            <div className="max-w-md space-y-1">
                <h4 className="text-sm font-semibold text-slate-900 dark:text-slate-100">
                    {title}
                </h4>
                <p className="text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                    {description}
                </p>
            </div>
            {action && <div className="pt-1">{action}</div>}
        </div>
    );
}

type GlassFlashBannerProps = {
    success?: string | null;
    error?: string | null;
    className?: string;
};

export function GlassFlashBanner({
    success: explicitSuccess,
    error: explicitError,
    className,
}: GlassFlashBannerProps) {
    const { flash } = usePage().props;
    const successMessage = explicitSuccess ?? flash?.success ?? null;
    const errorMessage = explicitError ?? flash?.error ?? null;

    const activeMessage = errorMessage ?? successMessage;
    const isError = Boolean(errorMessage);
    const messageKey = activeMessage
        ? `${isError ? 'err' : 'ok'}:${activeMessage}`
        : null;

    const [dismissedKey, setDismissedKey] = useState<string | null>(null);

    if (!activeMessage || messageKey === dismissedKey) {
        return null;
    }

    return (
        <div
            role={isError ? 'alert' : 'status'}
            className={cn(
                'glass-panel flex items-center justify-between gap-3 rounded-2xl px-4 py-3 text-sm font-medium',
                isError
                    ? 'border-rose-500/30 bg-rose-500/10 text-rose-800 dark:border-rose-400/30 dark:bg-rose-400/12 dark:text-rose-200'
                    : 'border-emerald-500/30 bg-emerald-500/10 text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-400/12 dark:text-emerald-200',
                className,
            )}
        >
            <div className="flex items-center gap-2.5">
                {isError ? (
                    <AlertTriangleIcon className="h-4 w-4 shrink-0 text-rose-600 dark:text-rose-400" />
                ) : (
                    <CheckIcon className="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                )}
                <span>{activeMessage}</span>
            </div>

            <button
                type="button"
                onClick={() => setDismissedKey(messageKey)}
                aria-label="Dispensar aviso"
                className="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg opacity-70 transition-opacity hover:opacity-100"
            >
                <XIcon className="h-4 w-4" />
            </button>
        </div>
    );
}
