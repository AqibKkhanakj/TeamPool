<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectAllocationRunRequest;
use App\Http\Requests\StoreAllocationRunRequest;
use App\Models\AllocationRun;
use App\Models\Pool;
use App\Models\User;
use App\Services\Allocation\AllocationRunService;
use Illuminate\Http\JsonResponse;

class AllocationRunController extends Controller
{
    public function __construct(private AllocationRunService $allocationRuns) {}

    public function store(StoreAllocationRunRequest $request): JsonResponse
    {
        $run = $this->allocationRuns->createRun(
            $request->integer('pool_id'),
            $this->authenticatedUser($request->user()),
        );

        return response()->json($run, 201);
    }

    public function correct(CorrectAllocationRunRequest $request, AllocationRun $run): JsonResponse
    {
        $correctedRun = $this->allocationRuns->correctRun(
            $run->id,
            $this->authenticatedUser($request->user()),
            $request->string('reason')->toString(),
        );

        return response()->json($correctedRun, 201);
    }

    public function current(Pool $pool): JsonResponse
    {
        $run = $this->allocationRuns->getCurrentRun($pool->id);

        if ($run === null) {
            return response()->json(['message' => 'No current allocation run found.'], 404);
        }

        return response()->json($run);
    }

    public function history(Pool $pool): JsonResponse
    {
        return response()->json(
            $this->allocationRuns->getRunHistory($pool->id),
        );
    }

    private function authenticatedUser(?User $user): User
    {
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
