<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';

type ContributionRow = {
    amount_cents: number;
    date: string;
    status: string;
    pool_name: string;
    fan_name?: string;
};

defineProps<{
    contributions: ContributionRow[];
    showFanName: boolean;
}>();

const page = usePage();
const title = page.props.auth.user?.role === 'fan' ? 'My Contributions' : 'Contributions';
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
                    <tr v-if="contributions.length === 0">
                        <td
                            class="px-4 py-6 text-slate-500"
                            :colspan="showFanName ? 5 : 4"
                        >
                            No contributions to display.
                        </td>
                    </tr>
                    <tr
                        v-for="(contribution, index) in contributions"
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
        </div>
    </AppLayout>
</template>
