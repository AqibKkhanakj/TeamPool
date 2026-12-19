<?php

namespace App\Services\Payments;

use App\Enums\ContributionStatus;
use App\Models\Contribution;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class FanContributionService
{
    /**
     * @return list<array{amount_cents: int, date: string, status: string, pool_name: string}>
     */
    public function getMyContributions(User $fan): array
    {
        $this->assertFan($fan);

        $contributions = Contribution::query()
            ->with('pool:id,name')
            ->where('user_id', $fan->id)
            ->whereIn('status', [
                ContributionStatus::Paid,
                ContributionStatus::Refunded,
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $payload = [];

        foreach ($contributions as $contribution) {
            $payload[] = [
                'amount_cents' => $contribution->amount_cents,
                'date' => $contribution->created_at?->toDateString() ?? '',
                'status' => $contribution->status->value,
                'pool_name' => $contribution->pool->name,
            ];
        }

        return $payload;
    }

    private function assertFan(User $fan): void
    {
        if (! $fan->isFan()) {
            throw new AuthorizationException('Only fans can view their contributions.');
        }
    }
}
