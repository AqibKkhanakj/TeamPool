<script setup lang="ts">
import LoginForm from '@/components/LoginForm.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Login" />
    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
        <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-xl font-semibold text-slate-900">Sign in to TeamPool</h1>
            <p class="mt-1 mb-6 text-sm text-slate-500">
                Use your admin or fan account to continue.
            </p>
            <LoginForm />
        </div>
    </div>
</template>
