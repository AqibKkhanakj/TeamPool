<script setup lang="ts">
withDefaults(
    defineProps<{
        size?: 'sm' | 'md' | 'lg';
        framed?: boolean;
    }>(),
    {
        size: 'md',
        framed: true,
    },
);

const sizeClass = {
    sm: 'h-7',
    md: 'h-9',
    lg: 'h-12',
} as const;
</script>

<template>
    <span
        class="inline-flex items-center"
        :class="framed ? 'rounded-control bg-dark px-2 py-1.5' : ''"
    >
        <img
            src="/images/logo.png"
            alt="Hybrid Media Works"
            class="w-auto object-contain"
            :class="sizeClass[size]"
        />
    </span>
</template>
