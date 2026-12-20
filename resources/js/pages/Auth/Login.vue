<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import AppToaster from '@/components/AppToaster.vue';
import LoginForm from '@/components/LoginForm.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Login" />
    <div class="flex min-h-screen items-center justify-center bg-app px-4 py-8">
        <div class="panel w-full max-w-md p-6 shadow-sm">
            <div class="mb-6 flex flex-col items-center text-center">
                <AppLogo size="lg" />
                <h1 class="mt-4 text-xl font-semibold text-ink">
                    Sign in to TeamPool
                </h1>
                <p class="mt-1 text-sm text-muted">
                    Use your admin or fan account to continue.
                </p>
            </div>
            <LoginForm />
        </div>
        <AppToaster />
    </div>
</template>
