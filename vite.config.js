import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/npiub-institutional.css', 'resources/css/studio.css', 'resources/css/atlas.css', 'resources/js/npiub/atlas.ts', 'resources/js/npiub/atlas-home.ts', 'resources/js/npiub/studio.ts', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
        vue(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
