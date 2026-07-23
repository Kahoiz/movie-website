import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                bunny('Fredoka', {
                    weights: [500, 600, 700],
                }),
            ],
        }),
        tailwindcss(),
    ],
    build: {
        // `build --watch` recompiles assets on change. Polling is required for file changes to be
        // detected across the Docker bind mount (native inotify events don't cross it on WSL).
        watch: {
            chokidar: {
                usePolling: true,
                interval: 300,
            },
        },
    },
});
