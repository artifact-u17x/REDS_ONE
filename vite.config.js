import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/table-handler.css',
                'resources/js/table-handler.js',
                'resources/css/garden-map.css',
                'resources/js/garden-map.js',
                'resources/js/layer-metadata.js',
                'resources/js/device-data.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        hmr: {
            host: '127.0.0.1',
        },
    },
});
