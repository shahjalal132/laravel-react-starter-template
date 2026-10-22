import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';

const isSail = process.env.LARAVEL_SAIL === '1';
const vitePort = Number(process.env.VITE_PORT ?? 5173);

export default defineConfig({
    server: isSail ? {
        host: '0.0.0.0',
        port: vitePort,
        strictPort: true,
        hmr: { host: process.env.VITE_HMR_HOST ?? 'localhost' },
    } : undefined,
    plugins: [
        laravel({
            input: 'resources/js/app.tsx',
            refresh: true,
        }),
        tailwindcss(),
        react(),
    ],
});
