<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LockKeyhole, Mail } from '@lucide/vue';

const form = useForm({
    email: '',
    password: '',
});

function submit(): void {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <form class="space-y-4" @submit.prevent="submit">
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-700">
                Email
            </label>
            <div class="relative">
                <Mail class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    required
                    class="w-full rounded-md border border-slate-300 py-2 pr-3 pl-9 text-sm outline-none focus:border-slate-500"
                />
            </div>
            <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                {{ form.errors.email }}
            </p>
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
                Password
            </label>
            <div class="relative">
                <LockKeyhole class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" />
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    required
                    class="w-full rounded-md border border-slate-300 py-2 pr-3 pl-9 text-sm outline-none focus:border-slate-500"
                />
            </div>
            <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">
                {{ form.errors.password }}
            </p>
        </div>

        <button
            type="submit"
            class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
            :disabled="form.processing"
        >
            Sign in
        </button>
    </form>
</template>
