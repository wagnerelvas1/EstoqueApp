<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @class(['dark' => ($appearance ?? 'light') === 'dark'])
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <script>
            (function () {
                const cookieMatch = document.cookie.match(/(?:^|;\s*)estoque_appearance=(light|dark)/);
                let saved = cookieMatch ? cookieMatch[1] : null;

                if (!saved) {
                    try {
                        const stored = window.localStorage.getItem('estoque_appearance');
                        if (stored === 'light' || stored === 'dark') {
                            saved = stored;
                        }
                    } catch {
                        saved = null;
                    }
                }

                const theme = saved === 'dark' ? 'dark' : @json(($appearance ?? 'light') === 'dark' ? 'dark' : 'light');
                document.documentElement.classList.toggle('dark', theme === 'dark');
                document.documentElement.style.colorScheme = theme;
            })();
        </script>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'EstoqueApp') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased selection:bg-sky-500/20 selection:text-sky-900 dark:selection:bg-sky-400/25 dark:selection:text-sky-100">
        <x-inertia::app />
    </body>
</html>
