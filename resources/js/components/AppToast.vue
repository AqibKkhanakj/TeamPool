<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const page = usePage();
const visible = ref(false);
let hideTimer: ReturnType<typeof setTimeout> | null = null;

const toast = computed(() => {
    if (page.props.flash.success) {
        return {
            type: 'success' as const,
            message: page.props.flash.success,
        };
    }

    if (page.props.flash.error) {
        return {
            type: 'error' as const,
            message: page.props.flash.error,
        };
    }

    const errors = page.props.errors as Record<string, string> | undefined;
    const message = errors?.allocation ?? errors?.reason ?? errors?.pool_id;

    if (message) {
        return {
            type: 'error' as const,
            message,
        };
    }

    return null;
});

function clearHideTimer(): void {
    if (hideTimer !== null) {
        clearTimeout(hideTimer);
        hideTimer = null;
    }
}

watch(
    toast,
    (value) => {
        clearHideTimer();

        if (value === null) {
            visible.value = false;
            return;
        }

        visible.value = true;
        hideTimer = setTimeout(() => {
            visible.value = false;
        }, 4000);
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearHideTimer();
});
</script>

<template>
    <div
        v-if="visible && toast"
        class="fixed top-4 right-4 z-50 max-w-sm rounded-control border px-4 py-3 text-sm shadow-lg"
        :class="
            toast.type === 'success'
                ? 'border-brand bg-brand-soft text-brand-foreground'
                : 'border-danger/20 bg-danger-soft text-danger'
        "
        role="status"
    >
        {{ toast.message }}
    </div>
</template>
