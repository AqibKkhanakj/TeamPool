<?php

namespace App\Jobs;

use App\Services\Payments\ContributionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessPaymentEventJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $paymentEventId) {}

    public function handle(ContributionService $contributionService): void
    {
        $contributionService->processPaymentEvent($this->paymentEventId);
    }
}
