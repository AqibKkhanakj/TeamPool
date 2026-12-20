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
        label: page.props.auth.user?.role === 'fan' ? 'My Contributions' : 'Contributions',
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
    <aside class="flex w-64 shrink-0 flex-col border-r border-slate-200 bg-white">
        <div class="border-b border-slate-200 px-5 py-4">
            <p class="text-sm font-semibold text-slate-900">TeamPool</p>
            <p class="text-xs text-slate-500">Modules</p>
        </div>
        <nav class="flex flex-1 flex-col gap-1 p-3">
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                class="flex items-center gap-2 rounded-md px-3 py-2 text-sm"
                :class="
                    isActive(item.href)
                        ? 'bg-slate-900 text-white'
                        : 'text-slate-700 hover:bg-slate-100'
                "
            >
                <component :is="item.icon" class="h-4 w-4" />
                {{ item.label }}
            </Link>
        </nav>
    </aside>
</template>
