import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

const shown = new Set<string>();

function showToast(type: FlashToast['type'], message: string): void {
    const key = `${type}:${message}`;

    if (shown.has(key)) {
        return;
    }

    shown.add(key);
    toast[type](message, {
        duration: 5000,
        closeButton: true,
    });
}

export function initializeFlashToast(): void {
    router.on('start', () => {
        shown.clear();
    });

    router.on('flash', (event) => {
        const data = event.detail.flash.toast as FlashToast | undefined;

        if (!data?.message) {
            return;
        }

        showToast(data.type, data.message);
    });

    router.on('error', (event) => {
        const messages = [
            ...new Set(
                Object.values(event.detail.errors).filter(
                    (message): message is string => Boolean(message),
                ),
            ),
        ];

        messages.forEach((message) => {
            showToast('error', message);
        });
    });
}
