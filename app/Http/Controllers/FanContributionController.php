<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Payments\FanContributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FanContributionController extends Controller
{
    public function __construct(private FanContributionService $fanContributions) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json(
            $this->fanContributions->getMyContributions(
                $this->authenticatedUser($request->user()),
            ),
        );
    }

    private function authenticatedUser(?User $user): User
    {
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
