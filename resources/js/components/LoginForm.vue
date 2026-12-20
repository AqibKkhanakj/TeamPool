<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LockKeyhole, Mail } from '@lucide/vue';
import { ref } from 'vue';

const form = useForm({
    email: '',
    password: '',
});

const showPassword = ref(false);

function submit(): void {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <form class="space-y-4" @submit.prevent="submit">
        <div>
            <label for="email" class="field-label"> Email </label>
            <div class="relative">
                <Mail
                    class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-muted"
                />
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    autocomplete="username"
                    placeholder="Enter your email"
                    required
                    class="field-control pr-3 pl-9"
                />
            </div>
            <p v-if="form.errors.email" class="mt-1 text-sm text-danger">
                {{ form.errors.email }}
            </p>
        </div>

        <div>
            <label for="password" class="field-label"> Password </label>
            <div class="relative">
                <LockKeyhole
                    class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-muted"
                />
                <input
                    id="password"
                    v-model="form.password"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    required
                    class="field-control pr-10 pl-9"
                />
                <button
                    type="button"
                    class="absolute top-2 right-3 text-muted hover:text-ink"
                    :aria-label="
                        showPassword ? 'Hide password' : 'Show password'
                    "
                    @click="showPassword = !showPassword"
                >
                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                    <Eye v-else class="h-4 w-4" />
                </button>
            </div>
            <p v-if="form.errors.password" class="mt-1 text-sm text-danger">
                {{ form.errors.password }}
            </p>
        </div>

        <button
            type="submit"
            class="btn-primary w-full"
            :disabled="form.processing"
        >
            Sign in
        </button>
    </form>
</template>
