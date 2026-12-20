<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';

defineProps<{
    title: string;
}>();

const page = usePage();

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <header class="flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
        <div>
            <h1 class="text-lg font-semibold text-slate-900">{{ title }}</h1>
            <p class="text-sm text-slate-500">
                {{ page.props.auth.user?.name }} · {{ page.props.auth.user?.role }}
            </p>
        </div>
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"
            @click="logout"
        >
            <LogOut class="h-4 w-4" />
            Log out
        </button>
    </header>
</template>
