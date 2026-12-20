<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { History, ChevronDown } from '@lucide/vue';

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
    supersedes_id: number | null;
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
const selectedAction = ref<AllocationAction>(
    props.historyView ? 'history' : 'create',
);
const createForm = useForm({
    pool_id: props.selectedPoolId,
});
const correctForm = useForm({
    reason: '',
});
const confirmLocked = ref(false);
const confirmAlertOpen = ref(false);
const isProcessing = computed(
    () =>
        confirmLocked.value || createForm.processing || correctForm.processing,
);

const selectedPool = computed(
    () => props.pools.find((pool) => pool.id === selectedPoolId.value) ?? null,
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

const showConfirm = computed(() => {
    if (selectedAction.value === 'history') {
        return false;
    }

    if (selectedAction.value === 'create') {
        return props.allocationCan.create && props.currentRun === null;
    }

    return selectedAction.value === 'correct' && Boolean(props.currentRun);
});

const confirmAlertMessage = computed(() => {
    const poolName = selectedPool.value?.name ?? 'this pool';

    if (selectedAction.value === 'correct') {
        return `Rerun allocation for ${poolName}? This will create a new allocation run.`;
    }

    return `Run allocation for ${poolName}? This will distribute the pool funds to athletes.`;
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
    createForm.post('/admin/allocation-runs', {
        onFinish: () => {
            confirmLocked.value = false;
        },
    });
}

function correctRun(): void {
    if (!props.currentRun) {
        confirmLocked.value = false;
        return;
    }

    correctForm.post(`/admin/allocation-runs/${props.currentRun.id}/correct`, {
        onSuccess: () => correctForm.reset('reason'),
        onFinish: () => {
            confirmLocked.value = false;
        },
    });
}

function closeConfirmAlert(): void {
    confirmAlertOpen.value = false;
}

function requestAllocationConfirm(): void {
    if (isProcessing.value || !canRunAllocation.value) {
        return;
    }

    confirmAlertOpen.value = true;
}

function runAllocation(): void {
    if (isProcessing.value || !canRunAllocation.value) {
        closeConfirmAlert();
        return;
    }

    closeConfirmAlert();
    confirmLocked.value = true;

    if (selectedAction.value === 'create') {
        createRun();
        return;
    }

    if (selectedAction.value === 'correct') {
        correctRun();
        return;
    }

    confirmLocked.value = false;
}

function onConfirmAlertKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        closeConfirmAlert();
    }
}

watch(
    () => props.historyView,
    (historyView) => {
        if (historyView) {
            selectedAction.value = 'history';
        }
    },
);

onMounted(() => {
    window.addEventListener('keydown', onConfirmAlertKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onConfirmAlertKeydown);
});

function actionButtonClass(action: AllocationAction): string {
    return selectedAction.value === action ? 'btn-primary' : 'btn-secondary';
}

function isCurrentRun(run: AllocationRun): boolean {
    return props.currentRun?.id === run.id;
}
</script>

<template>
    <Head title="Allocations" />
    <AppLayout title="Allocations">
        <div class="space-y-6">
            <div class="panel space-y-4 p-4">
                <div>
                    <label for="pool" class="field-label"> Select Pool </label>
                    <div class="relative max-w-md">
                        <select
                            id="pool"
                            v-model="selectedPoolId"
                            class="field-control appearance-none pr-10"
                            :disabled="pools.length === 0 || isProcessing"
                            @change="changePool"
                        >
                            <option v-if="pools.length === 0" :value="null">
                                No closed pools
                            </option>
                            <option
                                v-for="pool in pools"
                                :key="pool.id"
                                :value="pool.id"
                            >
                                {{ pool.name }}
                            </option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-2.5 right-3 h-4 w-4 text-muted"
                        />
                    </div>
                    <p
                        v-if="pools.length === 0"
                        class="mt-2 text-sm text-red-600"
                    >
                        No closed pools available for allocation.
                    </p>

                    <p v-else class="mt-2 text-sm text-muted">
                        Please select a pool to proceed with its allocation.
                        Only closed pools are processed.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        v-if="allocationCan.create"
                        type="button"
                        :class="actionButtonClass('create')"
                        :disabled="isProcessing || Boolean(currentRun)"
                        @click="selectAction('create')"
                    >
                        Run allocation
                    </button>
                    <button
                        type="button"
                        :class="actionButtonClass('correct')"
                        :disabled="!currentRun?.can_correct || isProcessing"
                        @click="selectAction('correct')"
                    >
                        Rerun existing allocation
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

                <p v-if="currentRun" class="text-sm text-muted">
                    This pool allocation is run once you can now rerun it.
                </p>

                <form
                    v-if="selectedAction === 'correct'"
                    class="max-w-md"
                    @submit.prevent="requestAllocationConfirm"
                >
                    <label for="reason" class="field-label">
                        Correction reason
                    </label>
                    <input
                        id="reason"
                        v-model="correctForm.reason"
                        type="text"
                        class="field-control"
                        placeholder="Enter a reason for this correction"
                        :disabled="isProcessing"
                    />
                </form>

                <button
                    v-if="showConfirm"
                    type="button"
                    class="btn-primary"
                    :disabled="isProcessing || !canRunAllocation"
                    @click="requestAllocationConfirm"
                >
                    {{ isProcessing ? 'Running...' : 'Confirm' }}
                </button>
            </div>

            <div
                v-if="confirmAlertOpen"
                class="fixed inset-0 z-50 flex items-center justify-center bg-dark/40 p-4"
                @click.self="closeConfirmAlert"
            >
                <div
                    class="panel w-full max-w-md p-4"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="allocation-confirm-title"
                    aria-describedby="allocation-confirm-message"
                >
                    <h2
                        id="allocation-confirm-title"
                        class="text-base font-semibold text-ink"
                    >
                        Confirm allocation
                    </h2>
                    <p
                        id="allocation-confirm-message"
                        class="mt-2 text-sm text-muted"
                    >
                        {{ confirmAlertMessage }}
                    </p>
                    <div class="mt-4 flex justify-end gap-3">
                        <button
                            type="button"
                            class="btn-secondary"
                            @click="closeConfirmAlert"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="btn-primary"
                            @click="runAllocation"
                        >
                            Confirm
                        </button>
                    </div>
                </div>
            </div>

            <section
                v-if="selectedAction === 'history' && allocationCan.viewAny"
                class="panel space-y-4 p-4"
            >
                <div>
                    <h2 class="mb-3 text-base font-semibold text-ink">
                        History
                    </h2>
                    <div
                        v-if="history.length === 0"
                        class="flex flex-col items-center justify-center px-4 py-10 text-center"
                    >
                        <History class="h-8 w-8 text-muted" />
                        <p class="mt-3 text-sm font-medium text-ink">
                            No allocation history
                        </p>
                        <p class="mt-1 max-w-sm text-sm text-muted">
                            This pool does not have any allocation runs yet.
                            Create a run to see it here.
                        </p>
                    </div>
                    <div v-else class="space-y-3">
                        <article
                            v-for="run in history"
                            :key="run.id"
                            class="w-full rounded-control border px-4 py-3"
                            :class="
                                isCurrentRun(run)
                                    ? 'border-brand bg-brand-soft'
                                    : 'border-line bg-surface'
                            "
                        >
                            <div
                                class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-ink">
                                        Run {{ run.id }}
                                    </p>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-medium"
                                        :class="
                                            isCurrentRun(run)
                                                ? 'bg-brand text-brand-foreground'
                                                : 'bg-app text-muted'
                                        "
                                    >
                                        {{
                                            isCurrentRun(run)
                                                ? 'Current'
                                                : 'Superseded'
                                        }}
                                    </span>
                                </div>
                                <p class="text-sm text-muted">
                                    {{ run.created_at ?? '—' }}
                                </p>
                            </div>
                            <div
                                class="mt-2 flex flex-col gap-1 text-sm text-ink sm:flex-row sm:flex-wrap sm:gap-x-6"
                            >
                                <p>
                                    <span class="text-muted">Total:</span>
                                    {{ run.total_cents }} cents
                                </p>
                                <p>
                                    <span class="text-muted">Reason:</span>
                                    {{ run.reason ?? '—' }}
                                </p>
                                <p>
                                    <span class="text-muted">Supersedes:</span>
                                    {{
                                        run.supersedes_id
                                            ? `Run ${run.supersedes_id}`
                                            : '—'
                                    }}
                                </p>
                            </div>
                        </article>
                    </div>
                </div>

                <div v-if="allocationLines.total > 0" class="overflow-x-auto">
                    <h3 class="mb-3 text-base font-semibold text-ink">
                        Allocation lines
                    </h3>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Line</th>
                                <th>Run</th>
                                <th>Athlete</th>
                                <th>Weight</th>
                                <th>Amount (cents)</th>
                                <th>Run total (cents)</th>
                                <th>Reason</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="line in allocationLines.data"
                                :key="line.id"
                            >
                                <td>{{ line.id }}</td>
                                <td>{{ line.allocation_run_id }}</td>
                                <td>{{ line.athlete }}</td>
                                <td>{{ line.weight }}</td>
                                <td>{{ line.amount_cents }}</td>
                                <td>{{ line.run_total_cents }}</td>
                                <td>{{ line.reason ?? '—' }}</td>
                                <td>{{ line.created_at }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                        <button
                            type="button"
                            class="btn-secondary"
                            :disabled="!allocationLines.prev_page_url"
                            @click="
                                goToLinesPage(allocationLines.prev_page_url)
                            "
                        >
                            Previous
                        </button>
                        <span class="text-muted">
                            Page {{ allocationLines.current_page }} of
                            {{ allocationLines.last_page }} ·
                            {{ allocationLines.from }}-{{
                                allocationLines.to
                            }}
                            of {{ allocationLines.total }}
                        </span>
                        <button
                            type="button"
                            class="btn-secondary"
                            :disabled="!allocationLines.next_page_url"
                            @click="
                                goToLinesPage(allocationLines.next_page_url)
                            "
                        >
                            Next
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
