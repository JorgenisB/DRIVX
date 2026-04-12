import axios from 'axios';
import { createInertiaApp, router  } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import '../css/app.css';
import { initializeTheme } from './composables/useAppearance';
import { On } from '@/lib/native/bridge';
import { localNotificationEvents, type NotificationTappedPayload } from '@/lib/native/localNotifications';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

if (csrfToken) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// On 419 CSRF mismatch, reload the current page to get a fresh token
router.on('invalid', (event) => {
    const status = (event.detail?.response as Response | undefined)?.status;
    if (status === 419) {
        event.preventDefault();
        router.reload();
    }
});

window.router = router 
const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

On(localNotificationEvents.NotificationTapped, (payload?: NotificationTappedPayload) => {
    const targetUrl = typeof payload?.data?.url === 'string'
        ? payload.data.url
        : '/reminders?filter=active';

    router.visit(targetUrl);
});

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#ff2d7a',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
