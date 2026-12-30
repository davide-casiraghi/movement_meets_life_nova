import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/sass/custom.scss',
                'resources/css/fisio.css',
                'resources/js/app.js',
                'resources/js/gestionale-calendar.js',
                'resources/js/gestionale-reminders.js',
                'resources/js/gestionale-pdf-viewer.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        rollupOptions: {
            output: {
                // The pdf.js worker (.mjs) as .js: every web server sends it as JavaScript.
                assetFileNames: (asset) => ((asset.names?.[0] ?? asset.name ?? '').endsWith('.mjs') ? 'assets/[name]-[hash].js' : 'assets/[name]-[hash][extname]'),
            },
        },
    },
    css: {
        lightningcss: {
            errorRecovery: true,
        },
        preprocessorOptions: {
            scss: {
                quietDeps: true,
                silenceDeprecations: ['import', 'slash-div', 'global-builtin'],
            },
        },
    },
    server: {
        proxy: {
            '/webfonts': 'http://movement-meets-life-nova.test',
            '/images': 'http://movement-meets-life-nova.test',
            '/vendor/slick': 'http://movement-meets-life-nova.test',
        },
    },
});
