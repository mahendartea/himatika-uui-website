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
        if (
            e.key === 'F12' ||
            (e.ctrlKey && e.shiftKey && ['I', 'J', 'C', 'K'].includes(e.key.toUpperCase())) ||
            (e.ctrlKey && ['U', 'S'].includes(e.key.toUpperCase()))
        ) {
            e.preventDefault();
        }
    });

    const blockScreen = () => {
        document.body.innerHTML = `
            <div style="display:flex;align-items:center;justify-content:center;height:100vh;background:#020617;color:#f8fafc;font-family:sans-serif;text-align:center;padding:20px;">
                <div>
                    <h1 style="font-size:24px;font-weight:bold;margin-bottom:8px;">Akses Inspeksi Dibatasi</h1>
                    <p style="color:#94a3b8;font-size:14px;">Tutup Developer Tools dan muat ulang halaman untuk melanjutkan.</p>
                </div>
            </div>
        `;
    };

    setInterval(() => {
        const widthDiff = window.outerWidth - window.innerWidth > 160;
        const heightDiff = window.outerHeight - window.innerHeight > 160;
        if (widthDiff || heightDiff) {
            blockScreen();
        }
    }, 1000);
}