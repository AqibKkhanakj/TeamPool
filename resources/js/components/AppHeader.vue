<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { router, usePage } from '@inertiajs/vue3';
import { LogOut, Menu, X } from '@lucide/vue';

defineProps<{
    sidebarOpen: boolean;
}>();

const emit = defineEmits<{
    toggleSidebar: [];
}>();

const page = usePage();

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <header
        class="flex h-14 w-full items-center justify-between gap-3 bg-dark px-4 text-dark-foreground sm:px-6"
    >
        <div class="flex min-w-0 items-center gap-3">
            <button
                type="button"
                class="btn-header px-2 md:hidden"
                :aria-expanded="sidebarOpen"
                aria-controls="dashboard-sidebar"
                :aria-label="sidebarOpen ? 'Close menu' : 'Open menu'"
                @click="emit('toggleSidebar')"
            >
                <X v-if="sidebarOpen" class="h-5 w-5" />
                <Menu v-else class="h-5 w-5" />
            </button>
            <AppLogo size="sm" :framed="false" />
            <p class="truncate text-base font-semibold">TeamPool</p>
        </div>
        <div class="flex min-w-0 items-center gap-3">
            <p class="hidden truncate text-sm text-dark-muted sm:block">
                {{ page.props.auth.user?.name }} ·
                {{ page.props.auth.user?.role }}
            </p>
            <button type="button" class="btn-header" @click="logout">
                <LogOut class="h-4 w-4" />
                <span class="hidden sm:inline">Log out</span>
            </button>
        </div>
    </header>
</template>
