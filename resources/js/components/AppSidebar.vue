<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { HandCoins, Wallet } from '@lucide/vue';
import { computed } from 'vue';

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
    <aside
        class="flex w-full shrink-0 flex-col border-b border-line bg-surface md:w-64 md:border-r md:border-b-0"
    >
        <nav class="flex flex-1 flex-row gap-1 overflow-x-auto p-3 md:flex-col">
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                class="flex items-center gap-2 rounded-control px-3 py-2 text-sm whitespace-nowrap md:w-full"
                :class="
                    isActive(item.href)
                        ? 'bg-brand text-brand-foreground'
                        : 'text-ink hover:bg-brand-soft'
                "
            >
                <component :is="item.icon" class="h-4 w-4" />
                {{ item.label }}
            </Link>
        </nav>
    </aside>
</template>
