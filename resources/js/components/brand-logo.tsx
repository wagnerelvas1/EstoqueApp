import { useId } from 'react';
import { cn } from '@/lib/utils';

type BrandLogoProps = {
    size?: 'sm' | 'md' | 'lg';
    showWordmark?: boolean;
    subtitle?: string;
    className?: string;
};

const iconSizes = {
    sm: 'h-8 w-8 rounded-xl',
    md: 'h-10 w-10 rounded-2xl',
    lg: 'h-12 w-12 rounded-2xl',
} as const;

const titleSizes = {
    sm: 'text-sm',
    md: 'text-base',
    lg: 'text-xl',
} as const;

export function BrandLogo({
    size = 'md',
    showWordmark = true,
    subtitle,
    className,
}: BrandLogoProps) {
    const id = useId();
    const bgId = `${id}-bg`;
    const rimId = `${id}-rim`;
    const topId = `${id}-top`;
    const leftId = `${id}-left`;
    const rightId = `${id}-right`;

    return (
        <div className={cn('inline-flex items-center gap-3', className)}>
            <div
                className={cn(
                    'relative shrink-0 overflow-hidden shadow-sm ring-1 ring-white/40 dark:ring-white/15',
                    iconSizes[size],
                )}
            >
                <svg
                    viewBox="0 0 166 166"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    className="h-full w-full"
                    aria-hidden="true"
                >
                    <defs>
                        <linearGradient
                            id={bgId}
                            x1="8"
                            y1="6"
                            x2="158"
                            y2="160"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop offset="0%" stopColor="#38BDF8" />
                            <stop offset="52%" stopColor="#0071E3" />
                            <stop offset="100%" stopColor="#1D4ED8" />
                        </linearGradient>
                        <linearGradient
                            id={rimId}
                            x1="16"
                            y1="12"
                            x2="150"
                            y2="154"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop
                                offset="0%"
                                stopColor="#FFFFFF"
                                stopOpacity="0.72"
                            />
                            <stop
                                offset="100%"
                                stopColor="#FFFFFF"
                                stopOpacity="0.14"
                            />
                        </linearGradient>
                        <linearGradient
                            id={topId}
                            x1="50"
                            y1="40"
                            x2="116"
                            y2="84"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop
                                offset="0%"
                                stopColor="#FFFFFF"
                                stopOpacity="0.96"
                            />
                            <stop
                                offset="100%"
                                stopColor="#E0F2FE"
                                stopOpacity="0.8"
                            />
                        </linearGradient>
                        <linearGradient
                            id={leftId}
                            x1="45"
                            y1="66"
                            x2="83"
                            y2="128"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop
                                offset="0%"
                                stopColor="#FFFFFF"
                                stopOpacity="0.78"
                            />
                            <stop
                                offset="100%"
                                stopColor="#BAE6FD"
                                stopOpacity="0.46"
                            />
                        </linearGradient>
                        <linearGradient
                            id={rightId}
                            x1="83"
                            y1="66"
                            x2="121"
                            y2="128"
                            gradientUnits="userSpaceOnUse"
                        >
                            <stop
                                offset="0%"
                                stopColor="#E0F2FE"
                                stopOpacity="0.6"
                            />
                            <stop
                                offset="100%"
                                stopColor="#7DD3FC"
                                stopOpacity="0.3"
                            />
                        </linearGradient>
                    </defs>
                    <rect width="166" height="166" fill={`url(#${bgId})`} />
                    <rect
                        x="3"
                        y="3"
                        width="160"
                        height="160"
                        rx="36"
                        stroke={`url(#${rimId})`}
                        strokeWidth="3"
                    />
                    <path
                        d="M83 37L124 61L83 85L42 61L83 37Z"
                        fill={`url(#${topId})`}
                    />
                    <path
                        d="M42 61L83 85V130L42 106V61Z"
                        fill={`url(#${leftId})`}
                    />
                    <path
                        d="M124 61L83 85V130L124 106V61Z"
                        fill={`url(#${rightId})`}
                    />
                    <path
                        d="M83 37L124 61L83 85L42 61L83 37Z"
                        stroke="#FFFFFF"
                        strokeOpacity="0.88"
                        strokeWidth="3"
                        strokeLinejoin="round"
                    />
                    <path
                        d="M42 61V106L83 130L124 106V61"
                        stroke="#FFFFFF"
                        strokeOpacity="0.56"
                        strokeWidth="3"
                        strokeLinejoin="round"
                    />
                    <path
                        d="M83 85V130"
                        stroke="#FFFFFF"
                        strokeOpacity="0.68"
                        strokeWidth="3"
                        strokeLinecap="round"
                    />
                </svg>
            </div>

            {showWordmark && (
                <div className="flex flex-col leading-tight">
                    <span
                        className={cn(
                            'font-semibold tracking-tight text-slate-900 dark:text-slate-100',
                            titleSizes[size],
                        )}
                    >
                        Estoque
                        <span className="text-sky-600 dark:text-sky-400">
                            App
                        </span>
                    </span>
                    {subtitle && (
                        <span className="text-xs text-slate-500 dark:text-slate-400">
                            {subtitle}
                        </span>
                    )}
                </div>
            )}
        </div>
    );
}
