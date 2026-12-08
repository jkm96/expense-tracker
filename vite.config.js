import {defineConfig, loadEnv} from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig(({mode}) => {
    const env = loadEnv(mode, process.cwd(), '');
    const isDevelopment = mode === 'development';
    const devHost = env.VITE_DEV_HOST || 'localhost';
    const appOrigin = env.VITE_DEV_APP_ORIGIN || env.APP_URL || 'http://localhost:8003';

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js'],
                refresh: true,
            }),
        ],
        ...(isDevelopment && {
            server: {
                host: devHost,
                port: 5173,
                strictPort: true,
                cors: {
                    origin: [appOrigin], // allow only the Laravel dev server
                    methods: ['GET', 'HEAD', 'OPTIONS'],
                    credentials: true,
                },
                hmr: {
                    host: devHost,
                },
            },
        }),
    };
});
