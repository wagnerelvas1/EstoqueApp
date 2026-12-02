import { createInertiaApp } from '@inertiajs/react';
import { initializeTheme } from '@/lib/appearance';

const appName = import.meta.env.VITE_APP_NAME || 'EstoqueApp';

initializeTheme();

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#0071E3',
    },
});
