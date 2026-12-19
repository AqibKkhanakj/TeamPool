<?php

namespace App\Services\Allocation;

use App\DTOs\Allocation\AllocationMemberData;
use InvalidArgumentException;
use OverflowException;

class AllocationService
{
    /**
     * Distribute total cents across members using integer largest-remainder allocation.
     *
     * @param  array<int, mixed>  $members
     * @return array<int, int>
     */
    public function allocate(int $totalCents, array $members): array
    {
        if ($totalCents < 0) {
            throw new InvalidArgumentException('Total cents cannot be negative.');
        }

        if ($members === []) {
            return [];
        }

        $weights = $this->normalizedWeights($members);

        if ($this->allWeightsAreZero($weights)) {
            $weights = array_map(fn (): int => 1, $weights);
        }

        $totalWeight = $this->totalWeight($weights);

        $allocations = [];
        $remainders = [];
        $allocatedCents = 0;

        foreach ($weights as $memberId => $weight) {
            $product = $this->safeProduct($totalCents, $weight);
            $share = intdiv($product, $totalWeight);

            $allocations[$memberId] = $share;
            $remainders[$memberId] = $product % $totalWeight;
            $allocatedCents += $share;
        }

        $leftoverCents = $totalCents - $allocatedCents;
        $memberIds = array_keys($allocations);

        usort($memberIds, function (int $leftId, int $rightId) use ($remainders): int {
            if ($remainders[$leftId] === $remainders[$rightId]) {
                return $leftId <=> $rightId;
            }

            return $remainders[$rightId] <=> $remainders[$leftId];
        });

        for ($index = 0; $index < $leftoverCents; $index++) {
            $allocations[$memberIds[$index]]++;
        }

        ksort($allocations);

        if (array_sum($allocations) !== $totalCents) {
            throw new InvalidArgumentException('Allocated amounts must sum to the total cents.');
        }

        return $allocations;
    }

    /**
     * @param  array<int, mixed>  $members
     * @return array<int, int>
     */
    private function normalizedWeights(array $members): array
    {
        $weights = [];

        foreach ($members as $member) {
            if (! $member instanceof AllocationMemberData) {
                throw new InvalidArgumentException('Each member must be an AllocationMemberData instance.');
            }

            if ($member->weight < 0) {
                throw new InvalidArgumentException('Member weights cannot be negative.');
            }

            if (array_key_exists($member->id, $weights)) {
                throw new InvalidArgumentException('Member IDs must be unique.');
            }

            $weights[$member->id] = $member->weight;
        }

        return $weights;
    }

    /**
     * @param  array<int, int>  $weights
     */
    private function totalWeight(array $weights): int
    {
        $totalWeight = 0;

        foreach ($weights as $weight) {
            $totalWeight = $this->safeSum($totalWeight, $weight);
        }

        return $totalWeight;
    }

    /**
     * @param  array<int, int>  $weights
     */
    private function allWeightsAreZero(array $weights): bool
    {
        foreach ($weights as $weight) {
            if ($weight !== 0) {
                return false;
            }
        }

        return true;
    }

    private function safeProduct(int $left, int $right): int
    {
        if ($left !== 0 && $right > intdiv(PHP_INT_MAX, $left)) {
            throw new OverflowException('Allocation calculation overflowed.');
        }

        return $left * $right;
    }

    private function safeSum(int $left, int $right): int
    {
        if ($right > PHP_INT_MAX - $left) {
            throw new OverflowException('Allocation calculation overflowed.');
        }

        return $left + $right;
    }
}
