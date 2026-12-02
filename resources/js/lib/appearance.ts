import { router, usePage } from '@inertiajs/react';
import { useState, useSyncExternalStore } from 'react';
import { update as updateAppearance } from '@/actions/App/Http/Controllers/AppearanceSettingsController';
import type { ThemeMode } from '@/types/theme';

export const APPEARANCE_COOKIE_NAME = 'estoque_appearance';
const ONE_YEAR_IN_SECONDS = 60 * 60 * 24 * 365;

let currentClientTheme: ThemeMode | null = null;
const listeners = new Set<() => void>();

export function isThemeMode(value: unknown): value is ThemeMode {
    return value === 'light' || value === 'dark';
}

export function readClientTheme(fallback: ThemeMode = 'light'): ThemeMode {
    if (typeof document !== 'undefined') {
        const cookieMatch = document.cookie.match(
            /(?:^|;\s*)estoque_appearance=(light|dark)/,
        );
        if (cookieMatch && isThemeMode(cookieMatch[1])) {
            return cookieMatch[1];
        }
    }

    if (typeof window !== 'undefined') {
        try {
            const stored = window.localStorage.getItem(APPEARANCE_COOKIE_NAME);
            if (isThemeMode(stored)) {
                return stored;
            }
        } catch {
            // Ignore storage access errors in restricted browsing contexts.
        }
    }

    return fallback;
}

function notifyListeners(): void {
    for (const listener of listeners) {
        listener();
    }
}

function subscribeTheme(listener: () => void): () => void {
    listeners.add(listener);
    return () => {
        listeners.delete(listener);
    };
}

export function applyThemeToDocument(theme: ThemeMode): void {
    currentClientTheme = theme;

    if (typeof document !== 'undefined') {
        document.documentElement.classList.toggle('dark', theme === 'dark');
        document.documentElement.style.colorScheme = theme;
        document.cookie = `${APPEARANCE_COOKIE_NAME}=${theme}; path=/; max-age=${ONE_YEAR_IN_SECONDS}; SameSite=Lax`;
    }

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(APPEARANCE_COOKIE_NAME, theme);
        } catch {
            // Ignore storage access errors in restricted browsing contexts.
        }
    }

    notifyListeners();
}

export function initializeTheme(): void {
    const initial = readClientTheme('light');
    applyThemeToDocument(initial);
}

export function useAppearance() {
    const { appearance } = usePage().props;
    const serverTheme: ThemeMode = isThemeMode(appearance)
        ? appearance
        : 'light';

    const theme = useSyncExternalStore(
        subscribeTheme,
        () => currentClientTheme ?? readClientTheme(serverTheme),
        () => serverTheme,
    );

    const [isSaving, setIsSaving] = useState(false);
    const [lastSavedTheme, setLastSavedTheme] = useState<ThemeMode | null>(
        null,
    );

    function updateTheme(nextTheme: ThemeMode): void {
        applyThemeToDocument(nextTheme);
        setIsSaving(true);

        router.patch(
            updateAppearance.url(),
            { theme: nextTheme },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => {
                    setLastSavedTheme(nextTheme);
                },
                onFinish: () => {
                    setIsSaving(false);
                },
            },
        );
    }

    return {
        theme,
        isDark: theme === 'dark',
        isSaving,
        lastSavedTheme,
        updateTheme,
    };
}
