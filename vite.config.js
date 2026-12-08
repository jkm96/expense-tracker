import {defineConfig} from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({ mode }) => {
    const isDevelopment = mode === 'development';

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        ...(isDevelopment && {
            server: {
                host: '192.168.100.9',
                port: 5173,
                strictPort: true,
                cors: {
                    origin: ['http://192.168.100.9:8003'], // allow only Laravel dev server
                    methods: ['GET', 'HEAD', 'OPTIONS'],
                    credentials: true,
                },
                hmr: {
                    host: '192.168.100.9',
                },
            },
        }),
    };
});
