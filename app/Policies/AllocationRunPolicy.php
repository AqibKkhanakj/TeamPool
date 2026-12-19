<?php

namespace App\Policies;

use App\Models\AllocationRun;
use App\Models\User;

class AllocationRunPolicy
{
    /**
     * Show the allocation history.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Show allocation details.
     */
    public function view(User $user, AllocationRun $allocationRun): bool
    {
        return $user->isAdmin();
    }

    /**
     * Show the Create Allocation button.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Show the Correct Allocation button for the current run.
     */
    public function correct(User $user, AllocationRun $allocationRun): bool
    {
        return $user->isAdmin() && ! $allocationRun->isSuperseded();
    }

    public function update(User $user, AllocationRun $allocationRun): bool
    {
        return false;
    }

    public function delete(User $user, AllocationRun $allocationRun): bool
    {
        return false;
    }
}
