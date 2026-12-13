import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    base: './',
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('EB Garamond', {
                    alias: 'garamond',
                    weights: [400, 500],
                    fallbacks: ['Georgia', 'Times New Roman', 'serif'],
                    preload: [{ weight: 500 }],
                }),
                bunny('Plus Jakarta Sans', {
                    alias: 'jakarta',
                    weights: [400, 500, 600],
                    fallbacks: ['ui-sans-serif', 'system-ui', 'sans-serif'],
                    preload: [{ weight: 400 }, { weight: 500 }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
