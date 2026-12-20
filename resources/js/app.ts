import { createInertiaApp } from '@inertiajs/vue3';
import { initializeFlashToast } from '@/lib/flashToast';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color:
            typeof document === 'undefined'
                ? '#93d962'
                : getComputedStyle(document.documentElement)
                      .getPropertyValue('--brand')
                      .trim() || '#93d962',
    },
});

initializeFlashToast();
