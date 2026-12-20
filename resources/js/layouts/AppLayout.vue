<script setup lang="ts">
import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppToast from '@/components/AppToast.vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-app text-ink">
        <AppHeader />
        <div class="flex min-h-0 flex-1 flex-col md:flex-row">
            <AppSidebar />
            <main class="min-w-0 flex-1 p-4 sm:p-6">
                <h1 class="mb-4 text-xl font-semibold text-ink sm:mb-6">
                    {{ title }}
                </h1>
                <slot />
            </main>
        </div>
        <AppToast />
    </div>
</template>
