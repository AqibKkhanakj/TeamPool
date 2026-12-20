<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type PoolOption = {
    id: number;
    name: string;
    is_closed: boolean;
};

type AllocationLine = {
    athlete: string;
    amount_cents: number;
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

const props = defineProps<{
    pools: PoolOption[];
    selectedPoolId: number | null;
    currentRun: AllocationRun | null;
    history: AllocationRun[];
    allocationCan: {
        create: boolean;
        viewAny: boolean;
    };
}>();

const page = usePage();
const selectedPoolId = ref(props.selectedPoolId);
const createForm = useForm({
    pool_id: props.selectedPoolId,
});
const correctForm = useForm({
    reason: '',
});
const allocationError = computed(() => {
    const errors = page.props.errors as Record<string, string> | undefined;

    return errors?.allocation;
});

const selectedPool = computed(() =>
    props.pools.find((pool) => pool.id === selectedPoolId.value) ?? null,
);

function changePool(): void {
    router.get('/allocations', { pool_id: selectedPoolId.value }, { preserveState: true });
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
</script>

<template>
    <Head title="Allocations" />
    <AppLayout title="Allocations">
        <div class="space-y-6">
            <div class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <div>
                    <label for="pool" class="mb-1 block text-sm font-medium text-slate-700">Pool</label>
                    <select
                        id="pool"
                        v-model="selectedPoolId"
                        class="rounded-md border border-slate-300 px-3 py-2 text-sm"
                        @change="changePool"
                    >
                        <option v-for="pool in pools" :key="pool.id" :value="pool.id">
                            {{ pool.name }}
                        </option>
                    </select>
                </div>
                <button
                    v-if="allocationCan.create"
                    type="button"
                    class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-60"
                    :disabled="!selectedPool?.is_closed || currentRun !== null || createForm.processing"
                    @click="createRun"
                >
                    Create allocation
                </button>
            </div>

            <p v-if="allocationError" class="text-sm text-red-600">
                {{ allocationError }}
            </p>

            <section v-if="allocationCan.viewAny" class="rounded-xl border border-slate-200 bg-white p-4">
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
                    <form
                        v-if="currentRun.can_correct"
                        class="flex flex-wrap items-end gap-3"
                        @submit.prevent="correctRun"
                    >
                        <div>
                            <label for="reason" class="mb-1 block text-sm font-medium text-slate-700">
                                Correction reason
                            </label>
                            <input
                                id="reason"
                                v-model="correctForm.reason"
                                type="text"
                                class="rounded-md border border-slate-300 px-3 py-2 text-sm"
                            />
                            <p v-if="correctForm.errors.reason" class="mt-1 text-sm text-red-600">
                                {{ correctForm.errors.reason }}
                            </p>
                        </div>
                        <button
                            type="submit"
                            class="rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"
                            :disabled="correctForm.processing"
                        >
                            Correct allocation
                        </button>
                    </form>
                </div>
            </section>

            <section v-if="allocationCan.viewAny" class="rounded-xl border border-slate-200 bg-white p-4">
                <h2 class="mb-3 text-base font-semibold">History</h2>
                <p v-if="history.length === 0" class="text-sm text-slate-500">No allocation history.</p>
                <ul v-else class="space-y-3 text-sm">
                    <li v-for="run in history" :key="run.id" class="border-t border-slate-100 pt-3 first:border-t-0 first:pt-0">
                        <p class="font-medium">{{ run.total_cents }} cents · {{ run.created_at }}</p>
                        <p v-if="run.reason" class="text-slate-500">{{ run.reason }}</p>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
