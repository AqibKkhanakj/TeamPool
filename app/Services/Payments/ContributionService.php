<?php

namespace App\Services\Payments;

use RuntimeException;

class ContributionService
{
    public function processPaymentEvent(int $paymentEventId): void
    {
        throw new RuntimeException('Contribution payment processing is not implemented yet.');
    }
}
