<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { router, usePage } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';

const page = usePage();

function logout(): void {
    router.post('/logout');
}
</script>

<template>
    <header
        class="flex w-full flex-wrap items-center justify-between gap-3 bg-dark px-4 py-3 text-dark-foreground sm:px-6"
    >
        <div class="flex min-w-0 items-center gap-3">
            <AppLogo size="sm" :framed="false" />
            <p class="truncate text-base font-semibold">TeamPool</p>
        </div>
        <div class="flex min-w-0 items-center gap-3">
            <p class="truncate text-sm text-dark-muted">
                {{ page.props.auth.user?.name }} ·
                {{ page.props.auth.user?.role }}
            </p>
            <button type="button" class="btn-header" @click="logout">
                <LogOut class="h-4 w-4" />
                Log out
            </button>
        </div>
    </header>
</template>
