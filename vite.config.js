import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    // Relative, because the hosting serves the build from /public/build and `artisan serve` from /build.
    base: './',
    plugins: [laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], refresh: true })],
    worker: { format: 'es' },
});
