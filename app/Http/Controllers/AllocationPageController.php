<?php

namespace App\Http\Controllers;

use App\Models\AllocationLine;
use App\Models\AllocationRun;
use App\Models\Pool;
use App\Models\User;
use App\Services\Allocation\AllocationRunService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AllocationPageController extends Controller
{
    public function __construct(private AllocationRunService $allocationRuns) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        abort_unless($user->can('viewAny', AllocationRun::class), 403);

        $pools = Pool::query()
            ->orderBy('name')
            ->get(['id', 'name', 'period_start', 'period_end'])
            ->filter(fn (Pool $pool): bool => $pool->isClosed())
            ->values();
        $selectedPoolId = $request->integer('pool_id') ?: $pools->first()?->id;
        $selectedPool = $pools->firstWhere('id', $selectedPoolId) ?? $pools->first();

        $currentRun = $selectedPool === null
            ? null
            : $this->allocationRuns->getCurrentRun($selectedPool->id);

        $history = $selectedPool === null
            ? collect()
            : $this->allocationRuns->getRunHistory($selectedPool->id);

        if ($currentRun !== null) {
            $currentRun->load(['lines.poolMember:id,name,weight']);
        }

        $history->each(fn (AllocationRun $run) => $run->load(['lines.poolMember:id,name,weight']));

        $poolId = $selectedPool?->id;
        $allocationLines = AllocationLine::query()
            ->whereHas('allocationRun', function ($query) use ($poolId): void {
                if ($poolId === null) {
                    $query->whereRaw('0 = 1');

                    return;
                }

                $query->where('pool_id', $poolId);
            })
            ->with(['poolMember:id,name,weight', 'allocationRun:id,total_cents,reason'])
            ->orderBy('allocation_run_id')
            ->orderBy('id')
            ->paginate(4)
            ->withQueryString()
            ->appends([
                'pool_id' => $poolId,
                'view' => 'history',
            ])
            ->through(fn (AllocationLine $line): array => [
                'id' => $line->id,
                'allocation_run_id' => $line->allocation_run_id,
                'athlete' => $line->poolMember->name,
                'weight' => $line->poolMember->weight,
                'amount_cents' => $line->amount_cents,
                'run_total_cents' => $line->allocationRun->total_cents,
                'reason' => $line->allocationRun->reason,
                'created_at' => $line->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('Allocations/Index', [
            'pools' => $pools->map(fn (Pool $pool): array => [
                'id' => $pool->id,
                'name' => $pool->name,
                'is_closed' => $pool->isClosed(),
            ])->values(),
            'selectedPoolId' => $selectedPool?->id,
            'currentRun' => $currentRun === null ? null : $this->runPayload($user, $currentRun),
            'history' => $history->map(fn (AllocationRun $run): array => $this->runPayload($user, $run))->values(),
            'allocationLines' => $allocationLines,
            'historyView' => $request->query('view') === 'history' || $request->integer('page') > 1,
            'allocationCan' => [
                'create' => $user->can('create', AllocationRun::class),
                'viewAny' => $user->can('viewAny', AllocationRun::class),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function runPayload(User $user, AllocationRun $run): array
    {
        $lines = [];

        foreach ($run->lines as $line) {
            $lines[] = [
                'id' => $line->id,
                'allocation_run_id' => $line->allocation_run_id,
                'athlete' => $line->poolMember->name,
                'weight' => $line->poolMember->weight,
                'amount_cents' => $line->amount_cents,
                'created_at' => $line->created_at?->toDateTimeString(),
            ];
        }

        return [
            'id' => $run->id,
            'total_cents' => $run->total_cents,
            'reason' => $run->reason,
            'supersedes_id' => $run->supersedes_id,
            'created_at' => $run->created_at?->toDateTimeString(),
            'can_view' => $user->can('view', $run),
            'can_correct' => $user->can('correct', $run),
            'lines' => $lines,
        ];
    }
}
