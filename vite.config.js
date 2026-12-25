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
                /* latin-ext carries the Czech letters. */
                bunny('Young Serif', { weights: [400], subsets: ['latin', 'latin-ext'] }),
                bunny('Albert Sans', { weights: [400, 500, 600, 700], subsets: ['latin', 'latin-ext'] }),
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
