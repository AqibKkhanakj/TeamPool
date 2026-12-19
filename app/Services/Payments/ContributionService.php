<?php

namespace App\Services\Payments;

use App\Enums\ContributionStatus;
use App\Enums\PaymentEventStatus;
use App\Enums\PaymentEventType;
use App\Models\Contribution;
use App\Models\PaymentEvent;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class ContributionService
{
    public const FAILURE_UNKNOWN_CONTRIBUTION = 'unknown_contribution';

    public const FAILURE_AMOUNT_MISMATCH = 'amount_mismatch';

    public function processPaymentEvent(int $paymentEventId): void
    {
        DB::transaction(function () use ($paymentEventId): void {
            $paymentEvent = PaymentEvent::query()
                ->whereKey($paymentEventId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->alreadyHandled($paymentEvent)) {
                return;
            }

            $contribution = Contribution::query()
                ->where('public_id', $paymentEvent->contribution_reference)
                ->lockForUpdate()
                ->first();

            if ($contribution === null) {
                $this->reject($paymentEvent, self::FAILURE_UNKNOWN_CONTRIBUTION);

                return;
            }

            if ($contribution->amount_cents !== $paymentEvent->amount_cents) {
                $this->reject($paymentEvent, self::FAILURE_AMOUNT_MISMATCH);

                return;
            }

            match ($paymentEvent->type) {
                PaymentEventType::PaymentSucceeded => $this->applySucceeded($contribution, $paymentEvent),
                PaymentEventType::PaymentRefunded => $this->applyRefunded($contribution, $paymentEvent),
            };

            $this->markProcessed($paymentEvent);
        });
    }

    private function alreadyHandled(PaymentEvent $paymentEvent): bool
    {
        return in_array($paymentEvent->status, [
            PaymentEventStatus::Processed,
            PaymentEventStatus::Rejected,
        ], true);
    }

    private function applySucceeded(Contribution $contribution, PaymentEvent $paymentEvent): void
    {
        if ($contribution->status !== ContributionStatus::Pending) {
            return;
        }

        $contribution->update([
            'status' => ContributionStatus::Paid,
            'paid_at' => Date::createFromTimestamp($paymentEvent->provider_created_at),
        ]);
    }

    private function applyRefunded(Contribution $contribution, PaymentEvent $paymentEvent): void
    {
        if (! in_array($contribution->status, [
            ContributionStatus::Pending,
            ContributionStatus::Paid,
        ], true)) {
            return;
        }

        $contribution->update([
            'status' => ContributionStatus::Refunded,
            'refunded_at' => Date::createFromTimestamp($paymentEvent->provider_created_at),
        ]);
    }

    private function markProcessed(PaymentEvent $paymentEvent): void
    {
        $paymentEvent->update([
            'status' => PaymentEventStatus::Processed,
            'processed_at' => now(),
            'failure_code' => null,
        ]);
    }

    private function reject(PaymentEvent $paymentEvent, string $failureCode): void
    {
        $paymentEvent->update([
            'status' => PaymentEventStatus::Rejected,
            'processed_at' => now(),
            'failure_code' => $failureCode,
        ]);
    }
}
