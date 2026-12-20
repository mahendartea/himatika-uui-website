import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { formatTanggal, formatRupiah } from './Utils/formatters';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue);

        // Bisa langsung dipanggil di semua template Vue tanpa import
        app.config.globalProperties.$formatTanggal = formatTanggal;
        app.config.globalProperties.$formatRupiah = formatRupiah;

        return app.mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

if (import.meta.env.PROD) {
    document.addEventListener('contextmenu', (e) => e.preventDefault());

    document.addEventListener('keydown', (e) => {
        const key = e.key.toUpperCase();
        const isCtrlOrMeta = e.ctrlKey || e.metaKey;

        if (
            e.key === 'F12' ||
            (isCtrlOrMeta && e.shiftKey && ['I', 'J', 'C', 'K'].includes(key)) ||
            (isCtrlOrMeta && ['U', 'S'].includes(key))
        ) {
            e.preventDefault();
        }
    });
}