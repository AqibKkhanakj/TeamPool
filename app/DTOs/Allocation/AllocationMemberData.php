<?php

namespace App\DTOs\Allocation;

readonly class AllocationMemberData
{
    public int $weight;

    public function __construct(
        public int $id,
        ?int $weight = 0,
    ) {
        $this->weight = $weight ?? 0;
    }
}
