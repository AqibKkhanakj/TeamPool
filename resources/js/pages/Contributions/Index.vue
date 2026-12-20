<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';

type ContributionRow = {
    amount_cents: number;
    date: string;
    status: string;
    pool_name: string;
    fan_name?: string;
};

type ContributionPage = {
    data: ContributionRow[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    contributions: ContributionPage;
    showFanName: boolean;
}>();

const page = usePage();
const title = page.props.auth.user?.role === 'fan' ? 'My Contributions' : 'Contributions';

function goToPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.get(url, {}, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="title" />
    <AppLayout :title="title">
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600">
                    <tr>
                        <th v-if="showFanName" class="px-4 py-3 font-medium">Fan</th>
                        <th class="px-4 py-3 font-medium">Pool</th>
                        <th class="px-4 py-3 font-medium">Amount (cents)</th>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="contributions.data.length === 0">
                        <td
                            class="px-4 py-6 text-slate-500"
                            :colspan="showFanName ? 5 : 4"
                        >
                            No contributions to display.
                        </td>
                    </tr>
                    <tr
                        v-for="(contribution, index) in contributions.data"
                        :key="`${contribution.date}-${contribution.amount_cents}-${index}`"
                        class="border-t border-slate-100"
                    >
                        <td v-if="showFanName" class="px-4 py-3">{{ contribution.fan_name }}</td>
                        <td class="px-4 py-3">{{ contribution.pool_name }}</td>
                        <td class="px-4 py-3">{{ contribution.amount_cents }}</td>
                        <td class="px-4 py-3">{{ contribution.date }}</td>
                        <td class="px-4 py-3 capitalize">{{ contribution.status }}</td>
                    </tr>
                </tbody>
            </table>
            <div
                v-if="contributions.total > 0"
                class="flex flex-wrap items-center gap-3 border-t border-slate-100 px-4 py-3 text-sm"
            >
                <button
                    type="button"
                    class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-60"
                    :disabled="!contributions.prev_page_url"
                    @click="goToPage(contributions.prev_page_url)"
                >
                    Previous
                </button>
                <span>
                    Page {{ contributions.current_page }} of {{ contributions.last_page }}
                    · {{ contributions.from }}-{{ contributions.to }} of {{ contributions.total }}
                </span>
                <button
                    type="button"
                    class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-60"
                    :disabled="!contributions.next_page_url"
                    @click="goToPage(contributions.next_page_url)"
                >
                    Next
                </button>
            </div>
        </div>
    </AppLayout>
</template>
