import {defineConfig, loadEnv} from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'path';

export default defineConfig(({ mode }) => {
    process.env = { ...process.env, ...loadEnv(mode, process.cwd()) };
    const isDevelopment = mode === 'development';

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        define: {
            'import.meta.env.VITE_VAPID_PUBLIC_KEY': JSON.stringify(process.env.VITE_VAPID_PUBLIC_KEY),
        },
        resolve: {
            alias: {
                '@': path.resolve(__dirname, './resources/js'),
            },
        },
        ...(isDevelopment && {
            server: {
                host: '192.168.100.9', // Your local machine's IP address
                port: 5173, // Default Vite port
                strictPort: true,
                hmr: {
                    host: '192.168.100.9', // Your local machine's IP address
                },
            },
        }),
    };
});
