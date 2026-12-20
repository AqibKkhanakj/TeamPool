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
const title =
    page.props.auth.user?.role === 'fan' ? 'My Contributions' : 'Contributions';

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
        <div class="panel overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th v-if="showFanName">Fan</th>
                            <th>Pool</th>
                            <th>Amount (cents)</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="contributions.data.length === 0">
                            <td
                                class="text-muted"
                                :colspan="showFanName ? 5 : 4"
                            >
                                No contributions to display.
                            </td>
                        </tr>
                        <tr
                            v-for="(contribution, index) in contributions.data"
                            :key="`${contribution.date}-${contribution.amount_cents}-${index}`"
                        >
                            <td v-if="showFanName">
                                {{ contribution.fan_name }}
                            </td>
                            <td>{{ contribution.pool_name }}</td>
                            <td>{{ contribution.amount_cents }}</td>
                            <td>{{ contribution.date }}</td>
                            <td class="capitalize">
                                {{ contribution.status }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="contributions.total > 0"
                class="flex flex-wrap items-center gap-3 border-t border-line px-4 py-3 text-sm"
            >
                <button
                    type="button"
                    class="btn-secondary"
                    :disabled="!contributions.prev_page_url"
                    @click="goToPage(contributions.prev_page_url)"
                >
                    Previous
                </button>
                <span class="text-muted">
                    Page {{ contributions.current_page }} of
                    {{ contributions.last_page }} · {{ contributions.from }}-{{
                        contributions.to
                    }}
                    of {{ contributions.total }}
                </span>
                <button
                    type="button"
                    class="btn-secondary"
                    :disabled="!contributions.next_page_url"
                    @click="goToPage(contributions.next_page_url)"
                >
                    Next
                </button>
            </div>
        </div>
    </AppLayout>
</template>
