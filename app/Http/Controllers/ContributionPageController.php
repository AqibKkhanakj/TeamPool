<?php

namespace App\Http\Controllers;

use App\Enums\ContributionStatus;
use App\Models\Contribution;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContributionPageController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        if ($user->isFan()) {
            $contributions = Contribution::query()
                ->with('pool:id,name')
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    ContributionStatus::Paid,
                    ContributionStatus::Refunded,
                ])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(4)
                ->withQueryString()
                ->through(fn (Contribution $contribution): array => [
                    'amount_cents' => $contribution->amount_cents,
                    'date' => $contribution->created_at?->toDateString() ?? '',
                    'status' => $contribution->status->value,
                    'pool_name' => $contribution->pool->name,
                ]);

            return Inertia::render('Contributions/Index', [
                'contributions' => $contributions,
                'showFanName' => false,
            ]);
        }

        abort_unless($user->isAdmin(), 403);

        $contributions = Contribution::query()
            ->with(['pool:id,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(4)
            ->withQueryString()
            ->through(fn (Contribution $contribution): array => [
                'amount_cents' => $contribution->amount_cents,
                'date' => $contribution->created_at?->toDateString() ?? '',
                'status' => $contribution->status->value,
                'pool_name' => $contribution->pool->name,
                'fan_name' => $contribution->user->name,
            ]);

        return Inertia::render('Contributions/Index', [
            'contributions' => $contributions,
            'showFanName' => true,
        ]);
    }
}
