<script setup lang="ts">
import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppToaster from '@/components/AppToaster.vue';
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

defineProps<{
    title: string;
}>();

const page = usePage();
const sidebarOpen = ref(false);

function toggleSidebar(): void {
    sidebarOpen.value = !sidebarOpen.value;
}

function closeSidebar(): void {
    sidebarOpen.value = false;
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        closeSidebar();
    }
}

watch(
    () => page.url,
    () => {
        closeSidebar();
    },
);

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-app text-ink">
        <AppHeader
            :sidebar-open="sidebarOpen"
            @toggle-sidebar="toggleSidebar"
        />
        <div class="flex min-h-0 flex-1 flex-col md:flex-row">
            <AppSidebar :open="sidebarOpen" @close="closeSidebar" />
            <main class="min-w-0 flex-1 p-4 sm:p-6">
                <h1 class="mb-4 text-xl font-semibold text-ink sm:mb-6">
                    {{ title }}
                </h1>
                <slot />
            </main>
        </div>
        <AppToaster />
    </div>
</template>
