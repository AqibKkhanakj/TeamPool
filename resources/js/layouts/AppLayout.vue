<script setup lang="ts">
import AppHeader from '@/components/AppHeader.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import { usePage } from '@inertiajs/vue3';

defineProps<{
    title: string;
}>();

const page = usePage();
</script>

<template>
    <div class="flex min-h-screen bg-slate-50 text-slate-900">
        <AppSidebar />
        <div class="flex min-w-0 flex-1 flex-col">
            <AppHeader :title="title" />
            <main class="flex-1 p-6">
                <p
                    v-if="page.props.flash.success"
                    class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800"
                >
                    {{ page.props.flash.success }}
                </p>
                <slot />
            </main>
        </div>
    </div>
</template>
