<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { HandCoins, Wallet } from '@lucide/vue';
import { computed } from 'vue';

defineProps<{
    open: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

const page = usePage();

const items = computed(() => {
    const links = [];

    if (page.props.can.viewAllocations) {
        links.push({
            label: 'Allocations',
            href: '/allocations',
            icon: Wallet,
        });
    }

    links.push({
        label:
            page.props.auth.user?.role === 'fan'
                ? 'My Contributions'
                : 'Contributions',
        href: '/contributions',
        icon: HandCoins,
    });

    return links;
});

function isActive(href: string): boolean {
    return page.url === href || page.url.startsWith(`${href}?`);
}
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-x-0 top-14 bottom-0 z-40 bg-dark/40 md:hidden"
        @click="emit('close')"
    />
    <aside
        id="dashboard-sidebar"
        class="fixed top-14 bottom-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-line bg-surface transition-transform md:static md:top-auto md:bottom-auto md:z-auto md:translate-x-0"
        :class="open ? 'translate-x-0' : '-translate-x-full'"
    >
        <nav class="flex flex-1 flex-col gap-1 p-3">
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                class="flex w-full items-center gap-2 rounded-control px-3 py-2 text-sm"
                :class="
                    isActive(item.href)
                        ? 'bg-brand text-brand-foreground'
                        : 'text-ink hover:bg-brand-soft'
                "
                @click="emit('close')"
            >
                <component :is="item.icon" class="h-4 w-4" />
                {{ item.label }}
            </Link>
        </nav>
    </aside>
</template>
