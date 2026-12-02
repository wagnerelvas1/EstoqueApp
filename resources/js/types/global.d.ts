import type { Auth } from '@/types/auth';
import type { ThemeMode } from '@/types/theme';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            appearance: ThemeMode;
            auth: Auth;
            [key: string]: unknown;
        };
    }
}
