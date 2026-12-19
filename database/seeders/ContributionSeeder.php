<?php

namespace Database\Seeders;

use App\Enums\ContributionStatus;
use App\Models\Contribution;
use App\Models\Pool;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ContributionSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's contributions.
     */
    public function run(): void
    {
        $fanOne = User::query()->where('email', 'fan.one@example.com')->firstOrFail();
        $fanTwo = User::query()->where('email', 'fan.two@example.com')->firstOrFail();
        $pool = Pool::query()->where('name', 'Team Pool')->firstOrFail();

        $this->seedContribution($fanOne, $pool, 'c_001', 2500, ContributionStatus::Paid, 25);
        $this->seedContribution($fanOne, $pool, 'c_002', 1500, ContributionStatus::Paid, 20);
        $this->seedContribution($fanOne, $pool, 'c_003', 2000, ContributionStatus::Pending, 15);
        $this->seedContribution($fanTwo, $pool, 'c_004', 6000, ContributionStatus::Paid, 12);
        $this->seedContribution($fanTwo, $pool, 'c_005', 3000, ContributionStatus::Refunded, 8);
        $this->seedContribution($fanTwo, $pool, 'c_456', 2500, ContributionStatus::Pending, 5);
    }

    private function seedContribution(
        User $fan,
        Pool $pool,
        string $publicId,
        int $amountCents,
        ContributionStatus $status,
        int $daysAgo,
    ): void {
        $contributedAt = now()->subDays($daysAgo)->setTime(12, 0);
        $paidAt = null;
        $refundedAt = null;

        if ($status === ContributionStatus::Paid || $status === ContributionStatus::Refunded) {
            $paidAt = $contributedAt->copy()->addHour();
        }

        if ($status === ContributionStatus::Refunded) {
            $refundedAt = $contributedAt->copy()->addDay();
        }

        Contribution::factory()->create([
            'public_id' => $publicId,
            'user_id' => $fan->id,
            'pool_id' => $pool->id,
            'amount_cents' => $amountCents,
            'status' => $status,
            'paid_at' => $paidAt,
            'refunded_at' => $refundedAt,
            'created_at' => $contributedAt,
            'updated_at' => $refundedAt ?? $paidAt ?? $contributedAt,
        ]);
    }
}
