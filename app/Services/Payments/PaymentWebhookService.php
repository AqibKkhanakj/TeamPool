<?php

namespace App\Services\Payments;

use App\Enums\PaymentEventStatus;
use App\Jobs\ProcessPaymentEventJob;
use App\Models\PaymentEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class PaymentWebhookService
{
    /**
     * @param  array{id: string, type: string, created: int, data: array{contribution_id: string, amount_cents: int}}  $payload
     */
    public function receiveEvent(array $payload): void
    {
        try {
            DB::transaction(function () use ($payload): void {
                $existing = PaymentEvent::query()
                    ->where('event_id', $payload['id'])
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return;
                }

                $paymentEvent = PaymentEvent::query()->create([
                    'event_id' => $payload['id'],
                    'contribution_reference' => $payload['data']['contribution_id'],
                    'type' => $payload['type'],
                    'amount_cents' => $payload['data']['amount_cents'],
                    'provider_created_at' => $payload['created'],
                    'status' => PaymentEventStatus::Pending,
                ]);

                ProcessPaymentEventJob::dispatch($paymentEvent->id);
            });
        } catch (UniqueConstraintViolationException) {
            // A concurrent request already stored this event_id.
        }
    }
}
