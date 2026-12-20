<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type PoolOption = {
    id: number;
    name: string;
    is_closed: boolean;
};

type AllocationLine = {
    id: number;
    allocation_run_id: number;
    athlete: string;
    weight: number;
    amount_cents: number;
    run_total_cents: number;
    reason: string | null;
    created_at: string | null;
};

type AllocationLinePage = {
    data: AllocationLine[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    from: number | null;
    to: number | null;
    total: number;
};

type AllocationRun = {
    id: number;
    total_cents: number;
    reason: string | null;
    created_at: string | null;
    can_view: boolean;
    can_correct: boolean;
    lines: AllocationLine[];
};

type AllocationAction = 'create' | 'correct' | 'history';

const props = defineProps<{
    pools: PoolOption[];
    selectedPoolId: number | null;
    currentRun: AllocationRun | null;
    history: AllocationRun[];
    allocationLines: AllocationLinePage;
    historyView: boolean;
    allocationCan: {
        create: boolean;
        viewAny: boolean;
    };
}>();

const selectedPoolId = ref(props.selectedPoolId);
const selectedAction = ref<AllocationAction>(props.historyView ? 'history' : 'create');
const createForm = useForm({
    pool_id: props.selectedPoolId,
});
const correctForm = useForm({
    reason: '',
});
const isProcessing = computed(() => createForm.processing || correctForm.processing);

const selectedPool = computed(() =>
    props.pools.find((pool) => pool.id === selectedPoolId.value) ?? null,
);

const canRunAllocation = computed(() => {
    if (!selectedPool.value?.is_closed) {
        return false;
    }

    if (isProcessing.value) {
        return false;
    }

    if (selectedAction.value === 'create') {
        return props.allocationCan.create && props.currentRun === null;
    }

    if (selectedAction.value === 'correct') {
        return Boolean(props.currentRun?.can_correct);
    }

    return false;
});

function changePool(): void {
    router.get(
        '/allocations',
        {
            pool_id: selectedPoolId.value,
            view: selectedAction.value === 'history' ? 'history' : undefined,
        },
        { preserveState: true },
    );
}

function goToLinesPage(url: string | null): void {
    if (!url) {
        return;
    }

    router.get(url, {}, { preserveState: true, preserveScroll: true });
}

function selectAction(action: AllocationAction): void {
    selectedAction.value = action;
}

function createRun(): void {
    createForm.pool_id = selectedPoolId.value;
    createForm.post('/admin/allocation-runs');
}

function correctRun(): void {
    if (!props.currentRun) {
        return;
    }

    correctForm.post(`/admin/allocation-runs/${props.currentRun.id}/correct`, {
        onSuccess: () => correctForm.reset('reason'),
    });
}

function runAllocation(): void {
    if (isProcessing.value || !canRunAllocation.value) {
        return;
    }

    if (selectedAction.value === 'create') {
        createRun();
        return;
    }

    if (selectedAction.value === 'correct') {
        correctRun();
    }
}

function actionButtonClass(action: AllocationAction): string {
    return selectedAction.value === action
        ? 'rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white'
        : 'rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50';
}
</script>

<template>
    <Head title="Allocations" />
    <AppLayout title="Allocations">
        <div class="space-y-6">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
                <div>
                    <label for="pool" class="mb-1 block text-sm font-medium text-slate-700">
                        Closed pool
                    </label>
                    <select
                        id="pool"
                        v-model="selectedPoolId"
                        class="rounded-md border border-slate-300 px-3 py-2 text-sm"
                        :disabled="pools.length === 0 || isProcessing"
                        @change="changePool"
                    >
                        <option v-if="pools.length === 0" :value="null">
                            No closed pools
                        </option>
                        <option v-for="pool in pools" :key="pool.id" :value="pool.id">
                            {{ pool.name }}
                        </option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        v-if="allocationCan.create"
                        type="button"
                        :class="actionButtonClass('create')"
                        :disabled="isProcessing"
                        @click="selectAction('create')"
                    >
                        Create allocation run
                    </button>
                    <button
                        type="button"
                        :class="actionButtonClass('correct')"
                        :disabled="!currentRun?.can_correct || isProcessing"
                        @click="selectAction('correct')"
                    >
                        Correct existing run
                    </button>
                    <button
                        v-if="allocationCan.viewAny"
                        type="button"
                        :class="actionButtonClass('history')"
                        :disabled="isProcessing"
                        @click="selectAction('history')"
                    >
                        View history
                    </button>
                </div>

                <form
                    v-if="selectedAction === 'correct'"
                    class="max-w-md"
                    @submit.prevent="runAllocation"
                >
                    <label for="reason" class="mb-1 block text-sm font-medium text-slate-700">
                        Correction reason
                    </label>
                    <input
                        id="reason"
                        v-model="correctForm.reason"
                        type="text"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                        :disabled="isProcessing"
                    />
                </form>

                <button
                    v-if="selectedAction !== 'history'"
                    type="button"
                    class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
                    :disabled="isProcessing || !canRunAllocation"
                    @click="runAllocation"
                >
                    {{ isProcessing ? 'Running...' : 'Run Allocation' }}
                </button>
            </div>

            <section
                v-if="selectedAction !== 'history' && allocationCan.viewAny"
                class="rounded-xl border border-slate-200 bg-white p-4"
            >
                <h2 class="mb-3 text-base font-semibold">Current run</h2>
                <p v-if="!currentRun" class="text-sm text-slate-500">No current allocation run.</p>
                <div v-else-if="currentRun.can_view" class="space-y-3">
                    <p class="text-sm text-slate-600">
                        Total: {{ currentRun.total_cents }} cents
                    </p>
                    <ul class="space-y-1 text-sm">
                        <li v-for="line in currentRun.lines" :key="line.athlete">
                            {{ line.athlete }}: {{ line.amount_cents }} cents
                        </li>
                    </ul>
                </div>
            </section>

            <section
                v-if="selectedAction === 'history' && allocationCan.viewAny"
                class="space-y-4 rounded-xl border border-slate-200 bg-white p-4"
            >
                <div>
                    <h2 class="mb-3 text-base font-semibold">History</h2>
                    <p v-if="history.length === 0" class="text-sm text-slate-500">No allocation history.</p>
                    <ul v-else class="space-y-3 text-sm">
                        <li v-for="run in history" :key="run.id" class="border-t border-slate-100 pt-3 first:border-t-0 first:pt-0">
                            <p class="font-medium">Run {{ run.id }} · {{ run.total_cents }} cents · {{ run.created_at }}</p>
                            <p v-if="run.reason" class="text-slate-500">{{ run.reason }}</p>
                        </li>
                    </ul>
                </div>

                <div v-if="allocationLines.total > 0" class="overflow-x-auto">
                    <h3 class="mb-3 text-base font-semibold">Allocation lines</h3>
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-4 py-3 font-medium">Line</th>
                                <th class="px-4 py-3 font-medium">Run</th>
                                <th class="px-4 py-3 font-medium">Athlete</th>
                                <th class="px-4 py-3 font-medium">Weight</th>
                                <th class="px-4 py-3 font-medium">Amount (cents)</th>
                                <th class="px-4 py-3 font-medium">Run total (cents)</th>
                                <th class="px-4 py-3 font-medium">Reason</th>
                                <th class="px-4 py-3 font-medium">Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="line in allocationLines.data"
                                :key="line.id"
                                class="border-t border-slate-100"
                            >
                                <td class="px-4 py-3">{{ line.id }}</td>
                                <td class="px-4 py-3">{{ line.allocation_run_id }}</td>
                                <td class="px-4 py-3">{{ line.athlete }}</td>
                                <td class="px-4 py-3">{{ line.weight }}</td>
                                <td class="px-4 py-3">{{ line.amount_cents }}</td>
                                <td class="px-4 py-3">{{ line.run_total_cents }}</td>
                                <td class="px-4 py-3">{{ line.reason ?? '—' }}</td>
                                <td class="px-4 py-3">{{ line.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                        <button
                            type="button"
                            class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-60"
                            :disabled="!allocationLines.prev_page_url"
                            @click="goToLinesPage(allocationLines.prev_page_url)"
                        >
                            Previous
                        </button>
                        <span>
                            Page {{ allocationLines.current_page }} of {{ allocationLines.last_page }}
                            · {{ allocationLines.from }}-{{ allocationLines.to }} of {{ allocationLines.total }}
                        </span>
                        <button
                            type="button"
                            class="rounded-md border border-slate-300 px-3 py-1.5 hover:bg-slate-50 disabled:opacity-60"
                            :disabled="!allocationLines.next_page_url"
                            @click="goToLinesPage(allocationLines.next_page_url)"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
