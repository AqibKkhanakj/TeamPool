<?php

use App\Enums\ContributionStatus;
use App\Enums\PaymentEventStatus;
use App\Enums\PaymentEventType;
use App\Models\Contribution;
use App\Models\PaymentEvent;
use App\Services\Payments\ContributionService;
use Illuminate\Support\Facades\Date;

function contributionService(): ContributionService
{
    return app(ContributionService::class);
}

test('a pending contribution becomes paid', function () {
    // Arrange
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);
    $event = PaymentEvent::factory()->create([
        'event_id' => 'evt_123',
        'contribution_reference' => 'c_456',
        'type' => PaymentEventType::PaymentSucceeded,
        'amount_cents' => 2500,
        'provider_created_at' => 1765400000,
    ]);

    // Act
    contributionService()->processPaymentEvent($event->id);

    // Assert
    $contribution->refresh();
    $event->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Paid)
        ->and($contribution->paid_at?->equalTo(Date::createFromTimestamp(1765400000)))->toBeTrue()
        ->and($contribution->refunded_at)->toBeNull()
        ->and($event->status)->toBe(PaymentEventStatus::Processed)
        ->and($event->processed_at)->not->toBeNull()
        ->and($event->failure_code)->toBeNull();
});

test('a paid contribution becomes refunded', function () {
    // Arrange
    $paidAt = Date::createFromTimestamp(1765300000);
    $contribution = Contribution::factory()->paid()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
        'paid_at' => $paidAt,
    ]);
    $event = PaymentEvent::factory()->refunded()->create([
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765400000,
    ]);

    // Act
    contributionService()->processPaymentEvent($event->id);

    // Assert
    $contribution->refresh();
    $event->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Refunded)
        ->and($contribution->paid_at?->equalTo($paidAt))->toBeTrue()
        ->and($contribution->refunded_at?->equalTo(Date::createFromTimestamp(1765400000)))->toBeTrue()
        ->and($event->status)->toBe(PaymentEventStatus::Processed);
});

test('a refund before success remains refunded', function () {
    // Arrange
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);
    $refundEvent = PaymentEvent::factory()->refunded()->create([
        'event_id' => 'evt_refund_first',
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765400000,
    ]);
    $successEvent = PaymentEvent::factory()->create([
        'event_id' => 'evt_success_later',
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765400100,
    ]);

    // Act
    contributionService()->processPaymentEvent($refundEvent->id);
    contributionService()->processPaymentEvent($successEvent->id);

    // Assert
    $contribution->refresh();
    $refundEvent->refresh();
    $successEvent->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Refunded)
        ->and($contribution->paid_at)->toBeNull()
        ->and($contribution->refunded_at?->equalTo(Date::createFromTimestamp(1765400000)))->toBeTrue()
        ->and($refundEvent->status)->toBe(PaymentEventStatus::Processed)
        ->and($successEvent->status)->toBe(PaymentEventStatus::Processed);
});

test('reprocessing the same event causes no duplicate changes', function () {
    // Arrange
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);
    $event = PaymentEvent::factory()->create([
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765400000,
    ]);
    contributionService()->processPaymentEvent($event->id);
    $paidAt = $contribution->fresh()?->paid_at;
    $processedAt = $event->fresh()?->processed_at;

    // Act
    contributionService()->processPaymentEvent($event->id);

    // Assert
    $contribution->refresh();
    $event->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Paid)
        ->and($contribution->paid_at?->equalTo($paidAt))->toBeTrue()
        ->and($event->status)->toBe(PaymentEventStatus::Processed)
        ->and($event->processed_at?->equalTo($processedAt))->toBeTrue();
});

test('repeated success and refund events do not overwrite timestamps', function () {
    // Arrange
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);
    $firstSuccess = PaymentEvent::factory()->create([
        'event_id' => 'evt_success_1',
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765400000,
    ]);
    $secondSuccess = PaymentEvent::factory()->create([
        'event_id' => 'evt_success_2',
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765400500,
    ]);
    $firstRefund = PaymentEvent::factory()->refunded()->create([
        'event_id' => 'evt_refund_1',
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765401000,
    ]);
    $secondRefund = PaymentEvent::factory()->refunded()->create([
        'event_id' => 'evt_refund_2',
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
        'provider_created_at' => 1765401500,
    ]);

    // Act
    contributionService()->processPaymentEvent($firstSuccess->id);
    contributionService()->processPaymentEvent($secondSuccess->id);
    contributionService()->processPaymentEvent($firstRefund->id);
    contributionService()->processPaymentEvent($secondRefund->id);

    // Assert
    $contribution->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Refunded)
        ->and($contribution->paid_at?->equalTo(Date::createFromTimestamp(1765400000)))->toBeTrue()
        ->and($contribution->refunded_at?->equalTo(Date::createFromTimestamp(1765401000)))->toBeTrue()
        ->and($secondSuccess->fresh()?->status)->toBe(PaymentEventStatus::Processed)
        ->and($secondRefund->fresh()?->status)->toBe(PaymentEventStatus::Processed);
});

test('an unknown contribution is rejected', function () {
    // Arrange
    $event = PaymentEvent::factory()->create([
        'contribution_reference' => 'c_missing',
        'amount_cents' => 2500,
    ]);

    // Act
    contributionService()->processPaymentEvent($event->id);

    // Assert
    $event->refresh();

    expect($event->status)->toBe(PaymentEventStatus::Rejected)
        ->and($event->failure_code)->toBe(ContributionService::FAILURE_UNKNOWN_CONTRIBUTION)
        ->and($event->processed_at)->not->toBeNull()
        ->and(Contribution::query()->count())->toBe(0);
});

test('an amount mismatch is rejected', function () {
    // Arrange
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);
    $event = PaymentEvent::factory()->create([
        'contribution_reference' => 'c_456',
        'amount_cents' => 9999,
    ]);

    // Act
    contributionService()->processPaymentEvent($event->id);

    // Assert
    $contribution->refresh();
    $event->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Pending)
        ->and($contribution->paid_at)->toBeNull()
        ->and($event->status)->toBe(PaymentEventStatus::Rejected)
        ->and($event->failure_code)->toBe(ContributionService::FAILURE_AMOUNT_MISMATCH);
});

test('transaction rollback prevents partial updates', function () {
    // Arrange
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);
    $event = PaymentEvent::factory()->create([
        'contribution_reference' => 'c_456',
        'amount_cents' => 2500,
    ]);

    Contribution::updating(function (): void {
        throw new RuntimeException('Simulated processing failure.');
    });

    // Act
    $thrown = null;

    try {
        contributionService()->processPaymentEvent($event->id);
    } catch (RuntimeException $exception) {
        $thrown = $exception;
    } finally {
        Contribution::flushEventListeners();
    }

    // Assert
    expect($thrown)->toBeInstanceOf(RuntimeException::class);

    $contribution->refresh();
    $event->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Pending)
        ->and($contribution->paid_at)->toBeNull()
        ->and($event->status)->toBe(PaymentEventStatus::Pending)
        ->and($event->processed_at)->toBeNull();
});
