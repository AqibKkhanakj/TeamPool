<?php

use App\Enums\ContributionStatus;
use App\Enums\PaymentEventStatus;
use App\Enums\PaymentEventType;
use App\Jobs\ProcessPaymentEventJob;
use App\Models\Contribution;
use App\Models\PaymentEvent;
use App\Services\Payments\ContributionService;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function paymentWebhookPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 'evt_123',
        'type' => 'payment.succeeded',
        'created' => 1765400000,
        'data' => [
            'contribution_id' => 'c_456',
            'amount_cents' => 2500,
        ],
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $payload
 */
function postPaymentWebhook(array $payload, ?string $signature = 'auto'): TestResponse
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $server = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ];

    if ($signature === 'auto') {
        $server['HTTP_X_SIGNATURE'] = hash_hmac(
            'sha256',
            $body,
            (string) config('services.webhook.secret'),
        );
    } elseif ($signature !== null) {
        $server['HTTP_X_SIGNATURE'] = $signature;
    }

    return test()->call('POST', '/webhooks/payments', [], [], [], $server, $body);
}

test('a valid payment succeeded webhook is stored as pending and queued', function () {
    // Arrange
    Queue::fake();
    $contribution = Contribution::factory()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
        'status' => ContributionStatus::Pending,
    ]);
    $payload = paymentWebhookPayload();

    // Act
    $response = postPaymentWebhook($payload);

    // Assert
    $response->assertOk()
        ->assertJson(['status' => 'accepted']);

    $event = PaymentEvent::query()->where('event_id', 'evt_123')->first();

    expect($event)->not->toBeNull()
        ->and($event?->contribution_reference)->toBe('c_456')
        ->and($event?->type)->toBe(PaymentEventType::PaymentSucceeded)
        ->and($event?->amount_cents)->toBe(2500)
        ->and($event?->provider_created_at)->toBe(1765400000)
        ->and($event?->status)->toBe(PaymentEventStatus::Pending)
        ->and($event?->processed_at)->toBeNull();

    expect($contribution->fresh()?->status)->toBe(ContributionStatus::Pending);

    Queue::assertPushed(ProcessPaymentEventJob::class, function (ProcessPaymentEventJob $job) use ($event): bool {
        return $job->paymentEventId === $event?->id;
    });
});

test('a valid payment refunded webhook is stored as pending and queued', function () {
    // Arrange
    Queue::fake();
    $payload = paymentWebhookPayload([
        'id' => 'evt_refund_1',
        'type' => 'payment.refunded',
    ]);

    // Act
    $response = postPaymentWebhook($payload);

    // Assert
    $response->assertOk();

    $event = PaymentEvent::query()->where('event_id', 'evt_refund_1')->first();

    expect($event)->not->toBeNull()
        ->and($event?->type)->toBe(PaymentEventType::PaymentRefunded)
        ->and($event?->status)->toBe(PaymentEventStatus::Pending);

    Queue::assertPushed(ProcessPaymentEventJob::class, 1);
});

test('a missing signature is rejected', function () {
    // Arrange
    Queue::fake();
    $payload = paymentWebhookPayload();

    // Act
    $response = postPaymentWebhook($payload, null);

    // Assert
    $response->assertUnauthorized();
    expect(PaymentEvent::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('an invalid signature is rejected', function () {
    // Arrange
    Queue::fake();
    $payload = paymentWebhookPayload();

    // Act
    $response = postPaymentWebhook($payload, 'not-a-valid-signature');

    // Assert
    $response->assertUnauthorized();
    expect(PaymentEvent::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('a duplicate event returns success without another insert or job', function () {
    // Arrange
    Queue::fake();
    $payload = paymentWebhookPayload();
    postPaymentWebhook($payload)->assertOk();

    // Act
    $response = postPaymentWebhook($payload);

    // Assert
    $response->assertOk()
        ->assertJson(['status' => 'accepted']);

    expect(PaymentEvent::query()->count())->toBe(1);
    Queue::assertPushed(ProcessPaymentEventJob::class, 1);
});

test('the webhook rejects an unsupported event type', function () {
    // Arrange
    Queue::fake();
    $payload = paymentWebhookPayload(['type' => 'payment.failed']);

    // Act
    $response = postPaymentWebhook($payload);

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['type']);
    expect(PaymentEvent::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('the webhook rejects a negative amount', function () {
    // Arrange
    Queue::fake();
    $payload = paymentWebhookPayload([
        'data' => [
            'contribution_id' => 'c_456',
            'amount_cents' => -1,
        ],
    ]);

    // Act
    $response = postPaymentWebhook($payload);

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['data.amount_cents']);
    expect(PaymentEvent::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('the webhook rejects missing payload fields', function () {
    // Arrange
    Queue::fake();
    $payload = [
        'type' => 'payment.succeeded',
    ];

    // Act
    $response = postPaymentWebhook($payload);

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['id', 'created', 'data']);
    expect(PaymentEvent::query()->count())->toBe(0);
    Queue::assertNothingPushed();
});

test('the webhook endpoint is rate limited', function () {
    // Arrange
    Queue::fake();
    $payload = paymentWebhookPayload();

    foreach (range(1, 60) as $attempt) {
        postPaymentWebhook([
            ...$payload,
            'id' => 'evt_rate_'.$attempt,
        ])->assertOk();
    }

    // Act
    $response = postPaymentWebhook([
        ...$payload,
        'id' => 'evt_rate_61',
    ]);

    // Assert
    $response->assertTooManyRequests();
    expect(PaymentEvent::query()->count())->toBe(60);
});

test('the queued payment event job updates the contribution', function () {
    // Arrange
    Queue::fake();
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);
    $payload = paymentWebhookPayload();
    postPaymentWebhook($payload)->assertOk();

    $event = PaymentEvent::query()->where('event_id', 'evt_123')->firstOrFail();
    $job = Queue::pushed(ProcessPaymentEventJob::class)->sole();

    expect($contribution->fresh()?->status)->toBe(ContributionStatus::Pending)
        ->and($event->status)->toBe(PaymentEventStatus::Pending);

    // Act
    $job->handle(app(ContributionService::class));

    // Assert
    $contribution->refresh();
    $event->refresh();

    expect($contribution->status)->toBe(ContributionStatus::Paid)
        ->and($contribution->paid_at?->equalTo(Date::createFromTimestamp(1765400000)))->toBeTrue()
        ->and($event->status)->toBe(PaymentEventStatus::Processed)
        ->and($event->processed_at)->not->toBeNull();
});

test('sync queue processing updates the contribution after a signed webhook', function () {
    // Arrange
    $contribution = Contribution::factory()->pending()->create([
        'public_id' => 'c_456',
        'amount_cents' => 2500,
    ]);

    // Act
    $response = postPaymentWebhook(paymentWebhookPayload());

    // Assert
    $response->assertOk();

    $event = PaymentEvent::query()->where('event_id', 'evt_123')->first();
    $contribution->refresh();

    expect($event)->not->toBeNull()
        ->and($event?->status)->toBe(PaymentEventStatus::Processed)
        ->and($contribution->status)->toBe(ContributionStatus::Paid)
        ->and($contribution->paid_at?->equalTo(Date::createFromTimestamp(1765400000)))->toBeTrue();
});
