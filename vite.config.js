import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
        }),
        react(),
        tailwindcss(),
    ],
    server: {
        port: 5180,
        strictPort: true,
        // O Vite roda em container; o navegador o acessa pela porta publicada.
        hmr: { host: 'localhost' },
    },
    build: {
        rollupOptions: {
            output: {
                // Bibliotecas mudam pouco: separadas, continuam em cache entre deploys.
                manualChunks: { vendor: ['react', 'react-dom', '@inertiajs/react'] },
            },
        },
    },
});
