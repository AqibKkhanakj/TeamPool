<script setup lang="ts">
import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppToast from '@/components/AppToast.vue';

defineProps<{
    title: string;
}>();
</script>

<template>
    <div class="flex min-h-screen bg-slate-50 text-slate-900">
        <AppSidebar />
        <div class="flex min-w-0 flex-1 flex-col">
            <AppHeader :title="title" />
            <main class="flex-1 p-6">
                <slot />
            </main>
        </div>
        <AppToast />
    </div>
</template>
