import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ConfigProvider } from 'reka-ui';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { initializeTheme } from './composables/useAppearance';
import i18n, { loadLocale, loadPageTexts } from './i18n';
import { followKeyboard } from './lib/keyboard';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

// Downloaded next to the page, so neither waits for the other.
const texts = loadLocale(document.documentElement.lang);

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: async (name) => {
        const [page] = await Promise.all([
            resolvePageComponent(
                `./pages/${name}.vue`,
                import.meta.glob<DefineComponent>('./pages/**/*.vue'),
            ),
            texts,
            loadPageTexts(name),
        ]);

        return page;
    },
    setup({ el, App, props, plugin }) {
        const locale = (props.initialPage.props as any)?.locale || 'en';
        const dir = ['ar', 'he', 'fa'].includes(locale) ? 'rtl' : 'ltr';

        document.documentElement.lang = locale;
        document.documentElement.dir = dir;

        const app = createApp({
            render: () =>
                h(ConfigProvider, { dir }, { default: () => h(App, props) }),
        })
            .use(plugin)
            .use(i18n);

        app.mount(el);
    },
    progress: {
        color: 'var(--primary)',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

followKeyboard();

// Add global error handler to catch null reference errors
window.addEventListener('error', (event) => {
    if (event.error && event.error.message) {
        const message = event.error.message;
        if (message.includes('Cannot read properties of null')) {
            console.error('Null reference error caught:', {
                message: message,
                filename: event.filename,
                lineno: event.lineno,
                colno: event.colno,
                stack: event.error.stack,
            });
        }
    }
});

// Add unhandled promise rejection handler
window.addEventListener('unhandledrejection', (event) => {
    if (
        event.reason &&
        event.reason.message &&
        event.reason.message.includes('Cannot read properties of null')
    ) {
        console.error('Unhandled null reference error:', event.reason);
    }
});
