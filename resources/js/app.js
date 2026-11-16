import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

createInertiaApp({
    title: (title) => title ? `${title} - Tukar Faktur` : 'Tukar Faktur',
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });
        if (typeof window !== 'undefined' && typeof window.route !== 'undefined') {
            app.config.globalProperties.route = window.route;
        }
        app.use(plugin).mount(el);
    },
});

