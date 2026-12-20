<?php

namespace App\Http\Controllers;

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

        $pools = Pool::query()->orderBy('name')->get(['id', 'name', 'period_start', 'period_end']);
        $selectedPoolId = $request->integer('pool_id') ?: $pools->first()?->id;
        $selectedPool = $pools->firstWhere('id', $selectedPoolId);

        $currentRun = $selectedPool === null
            ? null
            : $this->allocationRuns->getCurrentRun($selectedPool->id);

        $history = $selectedPool === null
            ? collect()
            : $this->allocationRuns->getRunHistory($selectedPool->id);

        if ($currentRun !== null) {
            $currentRun->load(['lines.poolMember:id,name']);
        }

        $history->each(fn (AllocationRun $run) => $run->load(['lines.poolMember:id,name']));

        return Inertia::render('Allocations/Index', [
            'pools' => $pools->map(fn (Pool $pool): array => [
                'id' => $pool->id,
                'name' => $pool->name,
                'is_closed' => $pool->isClosed(),
            ])->values(),
            'selectedPoolId' => $selectedPool?->id,
            'currentRun' => $currentRun === null ? null : $this->runPayload($user, $currentRun),
            'history' => $history->map(fn (AllocationRun $run): array => $this->runPayload($user, $run))->values(),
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
                'athlete' => $line->poolMember->name,
                'amount_cents' => $line->amount_cents,
            ];
        }

        return [
            'id' => $run->id,
            'total_cents' => $run->total_cents,
            'reason' => $run->reason,
            'created_at' => $run->created_at?->toDateTimeString(),
            'can_view' => $user->can('view', $run),
            'can_correct' => $user->can('correct', $run),
            'lines' => $lines,
        ];
    }
}
