import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AuthForm from './Components/Auth/AuthForm.vue';
import ComponentShowcase from './Components/UI/ComponentShowcase.vue';

const authEl = document.getElementById('auth-app');

if (authEl) {
    createApp(AuthForm, {
        mode: authEl.dataset.mode,
        action: authEl.dataset.action,
        alternateUrl: authEl.dataset.alternateUrl,
        csrfToken: authEl.dataset.csrfToken,
        errors: JSON.parse(authEl.dataset.errors),
        oldInput: JSON.parse(authEl.dataset.oldInput),
    }).mount(authEl);
}

const appEl = document.getElementById('app');

if (appEl) {
    if (
        appEl.dataset.page ||
        document.querySelector('script[type="application/json"][data-page="app"]')
    ) {
        // Standard Inertia.js application mount
        createInertiaApp({
            resolve: (name) => {
                const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
                return pages[`./Pages/${name}.vue`];
            },
            setup({ el, App, props, plugin }) {
                createApp({ render: () => h(App, props) })
                    .use(plugin)
                    .mount(el);
            },
        });
    } else {
        // Direct route preview check
        const urlParams = new URLSearchParams(window.location.search);
        const path = window.location.pathname;

        if (urlParams.get('view') === 'showcase' || path === '/showcase') {
            // Standalone preview for Jobdesk 1 Reusable Components Showcase
            createApp(ComponentShowcase).mount(appEl);
        } else {
            import('./Pages/LandingPage.vue').then((module) => {
                createApp(module.default).mount(appEl);
            });
        }
    }
}