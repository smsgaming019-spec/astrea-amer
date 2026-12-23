import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Fonts are self-hosted through npm (@fontsource). No external font service is contacted.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/page.css', 'resources/js/app.js', 'resources/css/site.css', 'resources/js/site.js', 'resources/css/loyalty.css', 'resources/js/loyalty.js', 'resources/js/page.js', 'resources/css/widgets.css', 'resources/js/editor.js', 'resources/js/card-design.js', 'resources/js/push-form.js', 'resources/css/push.css', 'resources/js/auth.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    // three.js is one lazy chunk (~146 kB gzip), loaded only on capable devices when a 3D stage is near.
    build: { chunkSizeWarningLimit: 650 },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
