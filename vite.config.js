import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
        }),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
    },
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    const moduleId = id.replaceAll('\\', '/');

                    if (!moduleId.includes('/node_modules/')) {
                        return undefined;
                    }

                    if (moduleId.includes('/node_modules/reka-ui/')) {
                        return 'vendor-reka-ui';
                    }

                    if (moduleId.includes('/node_modules/@inertiajs/')) {
                        return 'vendor-inertia';
                    }

                    if (
                        moduleId.includes('/node_modules/vue/') ||
                        moduleId.includes('/node_modules/@vue/')
                    ) {
                        return 'vendor-vue';
                    }

                    return undefined;
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
