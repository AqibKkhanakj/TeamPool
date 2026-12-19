<?php

namespace App\Models;

use App\Enums\PaymentEventStatus;
use App\Enums\PaymentEventType;
use Database\Factories\PaymentEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $event_id
 * @property string $contribution_reference
 * @property PaymentEventType $type
 * @property int $amount_cents
 * @property int $provider_created_at
 * @property PaymentEventStatus $status
 * @property Carbon|null $processed_at
 * @property string|null $failure_code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'event_id',
    'contribution_reference',
    'type',
    'amount_cents',
    'provider_created_at',
    'status',
    'processed_at',
    'failure_code',
])]
class PaymentEvent extends Model
{
    /** @use HasFactory<PaymentEventFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PaymentEventType::class,
            'amount_cents' => 'integer',
            'provider_created_at' => 'integer',
            'status' => PaymentEventStatus::class,
            'processed_at' => 'datetime',
        ];
    }
}
