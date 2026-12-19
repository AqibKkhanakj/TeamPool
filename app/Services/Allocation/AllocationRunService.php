<?php

namespace App\Services\Allocation;

use App\DTOs\Allocation\AllocationMemberData;
use App\Enums\ContributionStatus;
use App\Exceptions\AllocationRunException;
use App\Models\AllocationLine;
use App\Models\AllocationRun;
use App\Models\Contribution;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AllocationRunService
{
    public function __construct(private AllocationService $allocationService) {}

    public function createRun(int $poolId, User $admin): AllocationRun
    {
        $this->assertAdmin($admin);

        return DB::transaction(function () use ($poolId, $admin): AllocationRun {
            $pool = $this->lockPool($poolId);
            $this->assertPeriodClosed($pool);

            if ($this->lockCurrentRun($poolId) !== null) {
                throw AllocationRunException::duplicateRun();
            }

            return $this->persistRun($pool, $admin);
        });
    }

    public function correctRun(int $runId, User $admin, string $reason): AllocationRun
    {
        $this->assertAdmin($admin);

        return DB::transaction(function () use ($runId, $admin, $reason): AllocationRun {
            $run = AllocationRun::query()->whereKey($runId)->lockForUpdate()->firstOrFail();
            $pool = $this->lockPool($run->pool_id);
            $this->assertPeriodClosed($pool);

            $currentRun = $this->lockCurrentRun($pool->id);

            if ($currentRun === null || $currentRun->id !== $run->id) {
                throw AllocationRunException::runNotCurrent();
            }

            return $this->persistRun($pool, $admin, $currentRun->id, $reason);
        });
    }

    public function getCurrentRun(int $poolId): ?AllocationRun
    {
        return AllocationRun::query()
            ->where('pool_id', $poolId)
            ->whereDoesntHave('supersededBy')
            ->with(['lines' => fn ($query) => $query->orderBy('pool_member_id')])
            ->first();
    }

    /**
     * @return Collection<int, AllocationRun>
     */
    public function getRunHistory(int $poolId): Collection
    {
        return AllocationRun::query()
            ->where('pool_id', $poolId)
            ->with(['lines' => fn ($query) => $query->orderBy('pool_member_id')])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    private function persistRun(
        Pool $pool,
        User $admin,
        ?int $supersedesId = null,
        ?string $reason = null,
    ): AllocationRun {
        $members = $this->lockMembers($pool->id);

        if ($members->isEmpty()) {
            throw AllocationRunException::noMembers();
        }

        $totalCents = $this->eligiblePaidTotal($pool);
        $memberData = $members
            ->map(fn (PoolMember $member): AllocationMemberData => new AllocationMemberData(
                $member->id,
                $member->weight,
            ))
            ->values()
            ->all();

        $allocations = $this->allocationService->allocate($totalCents, $memberData);

        $run = AllocationRun::query()->create([
            'pool_id' => $pool->id,
            'created_by' => $admin->id,
            'supersedes_id' => $supersedesId,
            'total_cents' => $totalCents,
            'input_snapshot' => [
                'total_cents' => $totalCents,
                'members' => $members
                    ->map(fn (PoolMember $member): array => [
                        'id' => $member->id,
                        'weight' => $member->weight,
                    ])
                    ->values()
                    ->all(),
            ],
            'reason' => $reason,
        ]);

        foreach ($allocations as $memberId => $amountCents) {
            AllocationLine::query()->create([
                'allocation_run_id' => $run->id,
                'pool_member_id' => $memberId,
                'amount_cents' => $amountCents,
            ]);
        }

        return $run->load(['lines' => fn ($query) => $query->orderBy('pool_member_id')]);
    }

    private function lockPool(int $poolId): Pool
    {
        return Pool::query()->whereKey($poolId)->lockForUpdate()->firstOrFail();
    }

    private function lockCurrentRun(int $poolId): ?AllocationRun
    {
        return AllocationRun::query()
            ->where('pool_id', $poolId)
            ->whereDoesntHave('supersededBy')
            ->lockForUpdate()
            ->first();
    }

    /**
     * @return Collection<int, PoolMember>
     */
    private function lockMembers(int $poolId): Collection
    {
        return PoolMember::query()
            ->where('pool_id', $poolId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function eligiblePaidTotal(Pool $pool): int
    {
        return (int) Contribution::query()
            ->where('pool_id', $pool->id)
            ->where('status', ContributionStatus::Paid)
            ->whereBetween('created_at', [$pool->period_start, $pool->period_end])
            ->lockForUpdate()
            ->get()
            ->sum('amount_cents');
    }

    private function assertAdmin(User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Only administrators can manage allocation runs.');
        }
    }

    private function assertPeriodClosed(Pool $pool): void
    {
        if (! $pool->isClosed()) {
            throw AllocationRunException::periodOpen();
        }
    }
}
