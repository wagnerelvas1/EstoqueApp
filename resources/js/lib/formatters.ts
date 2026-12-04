const FALLBACK_PLACEHOLDER = '—';

function parseNumeric(
    value: number | string | null | undefined,
): number | null {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    const numeric = typeof value === 'number' ? value : Number(value);

    return Number.isFinite(numeric) ? numeric : null;
}

function parseDate(value: string | Date | null | undefined): Date | null {
    if (!value) {
        return null;
    }

    const parsed = value instanceof Date ? value : new Date(value);

    return Number.isNaN(parsed.getTime()) ? null : parsed;
}

/**
 * Format stock quantities (`DECIMAL(15,4)`) respecting the unit's `casas_decimais` (`0..4`).
 */
export function formatQuantity(
    value: number | string | null | undefined,
    casasDecimais = 0,
    sigla?: string,
): string {
    const numeric = parseNumeric(value);
    if (numeric === null) {
        return FALLBACK_PLACEHOLDER;
    }

    const precision = Math.max(0, Math.min(4, Math.trunc(casasDecimais)));
    const formatted = new Intl.NumberFormat('pt-BR', {
        minimumFractionDigits: precision,
        maximumFractionDigits: precision,
    }).format(numeric);

    return sigla ? `${formatted} ${sigla}` : formatted;
}

/**
 * Format raw `DECIMAL(15,4)` values with fixed 4 decimal places in `pt-BR`.
 */
export function formatDecimal4(
    value: number | string | null | undefined,
): string {
    return formatQuantity(value, 4);
}

/**
 * Format integer counters in `pt-BR`.
 */
export function formatInteger(
    value: number | string | null | undefined,
): string {
    return formatQuantity(value, 0);
}

/**
 * Format standard monetary values in Brazilian Real (`BRL`, 2 decimal places).
 */
export function formatCurrencyBRL(
    value: number | string | null | undefined,
): string {
    const numeric = parseNumeric(value);
    if (numeric === null) {
        return FALLBACK_PLACEHOLDER;
    }

    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(numeric);
}

/**
 * Format unit cost values (`DECIMAL(15,4)`) in `BRL`, preserving up to 4 decimals when present.
 */
export function formatUnitCostBRL(
    value: number | string | null | undefined,
): string {
    const numeric = parseNumeric(value);
    if (numeric === null) {
        return FALLBACK_PLACEHOLDER;
    }

    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
        minimumFractionDigits: 2,
        maximumFractionDigits: 4,
    }).format(numeric);
}

/**
 * Format ISO dates/timestamps as `dd/mm/aaaa` in `pt-BR`.
 */
export function formatDatePtBr(
    value: string | Date | null | undefined,
): string {
    const parsed = parseDate(value);
    if (!parsed) {
        return FALLBACK_PLACEHOLDER;
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(parsed);
}

/**
 * Format ISO timestamps as `dd/mm/aaaa HH:mm` in `pt-BR`.
 */
export function formatDateTimePtBr(
    value: string | Date | null | undefined,
): string {
    const parsed = parseDate(value);
    if (!parsed) {
        return FALLBACK_PLACEHOLDER;
    }

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(parsed);
}

/**
 * Format sanitized CPF (11 digits), CNPJ (14 digits), or return international tax IDs untouched.
 */
export function formatDocument(value: string | null | undefined): string {
    if (!value || value.trim() === '') {
        return FALLBACK_PLACEHOLDER;
    }

    const cleaned = value.trim();

    if (/^\d{11}$/.test(cleaned)) {
        return cleaned.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
    }

    if (/^\d{14}$/.test(cleaned)) {
        return cleaned.replace(
            /(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/,
            '$1.$2.$3/$4-$5',
        );
    }

    return cleaned;
}

/**
 * Format percentage values in `pt-BR` with configurable fraction digits.
 */
export function formatPercentage(
    value: number | string | null | undefined,
    fractionDigits = 1,
): string {
    const numeric = parseNumeric(value);
    if (numeric === null) {
        return FALLBACK_PLACEHOLDER;
    }

    const formatted = new Intl.NumberFormat('pt-BR', {
        minimumFractionDigits: fractionDigits,
        maximumFractionDigits: fractionDigits,
    }).format(numeric);

    return `${formatted}%`;
}
