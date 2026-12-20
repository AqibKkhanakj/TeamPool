<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectAllocationRunRequest;
use App\Http\Requests\StoreAllocationRunRequest;
use App\Models\AllocationRun;
use App\Models\Pool;
use App\Models\User;
use App\Services\Allocation\AllocationRunService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AllocationRunController extends Controller
{
    public function __construct(private AllocationRunService $allocationRuns) {}

    public function store(StoreAllocationRunRequest $request): JsonResponse|RedirectResponse
    {
        $run = $this->allocationRuns->createRun(
            $request->integer('pool_id'),
            $this->authenticatedUser($request->user()),
        );

        return $this->allocationResponse($request, $run, 'Allocation run created.');
    }

    public function correct(CorrectAllocationRunRequest $request, AllocationRun $run): JsonResponse|RedirectResponse
    {
        $correctedRun = $this->allocationRuns->correctRun(
            $run->id,
            $this->authenticatedUser($request->user()),
            $request->string('reason')->toString(),
        );

        return $this->allocationResponse($request, $correctedRun, 'Allocation run corrected.');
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

    private function allocationResponse(Request $request, AllocationRun $run, string $message): JsonResponse|RedirectResponse
    {
        if ($request->header('X-Inertia')) {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => $message,
            ]);

            return redirect()->route('allocations.index', [
                'pool_id' => $run->pool_id,
                'view' => 'history',
            ]);
        }

        return response()->json($run, 201);
    }
}
