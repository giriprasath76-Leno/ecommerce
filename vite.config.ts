import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

const appPort = Number(process.env.APP_PORT ?? 8088);
const vitePort = Number(process.env.VITE_PORT ?? 5178);

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/storefront.css',
                'resources/css/catalogue.css',
                'resources/js/storefront.ts',
                'resources/js/admin.tsx',
            ],
            hotFile: 'storage/framework/vite.hot',
            refresh: ['resources/views/**', 'routes/**'],
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        host: '0.0.0.0',
        strictPort: true,
        cors: {
            origin: [`http://127.0.0.1:${appPort}`, `http://localhost:${appPort}`],
        },
        hmr: { host: 'localhost', clientPort: vitePort },
        origin: `http://localhost:${vitePort}`,
    },
});
