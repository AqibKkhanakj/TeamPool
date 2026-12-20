<?php

namespace App\Http\Controllers;

use App\Models\Contribution;
use App\Models\User;
use App\Services\Payments\FanContributionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContributionPageController extends Controller
{
    public function __construct(private FanContributionService $fanContributions) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        if ($user->isFan()) {
            return Inertia::render('Contributions/Index', [
                'contributions' => $this->fanContributions->getMyContributions($user),
                'showFanName' => false,
            ]);
        }

        abort_unless($user->isAdmin(), 403);

        $contributions = [];

        foreach (
            Contribution::query()
                ->with(['pool:id,name', 'user:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get() as $contribution
        ) {
            $contributions[] = [
                'amount_cents' => $contribution->amount_cents,
                'date' => $contribution->created_at?->toDateString() ?? '',
                'status' => $contribution->status->value,
                'pool_name' => $contribution->pool->name,
                'fan_name' => $contribution->user->name,
            ];
        }

        return Inertia::render('Contributions/Index', [
            'contributions' => $contributions,
            'showFanName' => true,
        ]);
    }
}
