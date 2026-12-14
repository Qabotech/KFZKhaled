import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            // admin.css / admin/*.ts: separate entries for the Blade admin area (/admin).
            input: [
                'resources/css/app.css',
                'resources/js/app.ts',
                'resources/css/admin.css',
                'resources/js/admin/dateInput.ts',
                'resources/js/admin/registrationViewer.ts',
            ],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
});
