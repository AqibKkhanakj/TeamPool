<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

test('webhook simulate posts a signed payment payload and prints the response', function () {
    // Arrange
    Http::preventStrayRequests();
    Http::fake([
        '*' => Http::response(['status' => 'accepted'], 200),
    ]);

    // Act
    $exitCode = Artisan::call('webhook:simulate');
    $output = Artisan::output();

    // Assert
    expect($exitCode)->toBe(0)
        ->and($output)->toContain('Status: 200')
        ->and($output)->toContain('{"status":"accepted"}');

    Http::assertSent(function (Request $request): bool {
        $payload = json_decode($request->body(), true);
        $signature = $request->header('X-Signature')[0] ?? '';
        $expectedSignature = hash_hmac(
            'sha256',
            $request->body(),
            (string) config('services.webhook.secret'),
        );

        return $request->url() === config('app.url').'/webhooks/payments'
            && $request->hasHeader('Content-Type', 'application/json')
            && $request->hasHeader('Accept', 'application/json')
            && hash_equals($expectedSignature, $signature)
            && ($payload['id'] ?? null) === 'evt_123'
            && ($payload['type'] ?? null) === 'payment.succeeded'
            && ($payload['data']['contribution_id'] ?? null) === 'c_456'
            && ($payload['data']['amount_cents'] ?? null) === 2500;
    });
});

test('webhook simulate keeps the event id fixed on repeated runs', function () {
    // Arrange
    Http::preventStrayRequests();
    Http::fake([
        '*' => Http::response(['status' => 'accepted'], 200),
    ]);

    // Act
    $firstExitCode = Artisan::call('webhook:simulate');
    $secondExitCode = Artisan::call('webhook:simulate');

    // Assert
    expect($firstExitCode)->toBe(0)
        ->and($secondExitCode)->toBe(0);

    Http::assertSentCount(2);
    Http::assertSent(function (Request $request): bool {
        $payload = json_decode($request->body(), true);

        return ($payload['id'] ?? null) === 'evt_123';
    });
});

test('webhook simulate fails when the webhook endpoint rejects the request', function () {
    // Arrange
    Http::preventStrayRequests();
    Http::fake([
        '*' => Http::response(['message' => 'Invalid signature.'], 401),
    ]);

    // Act
    $exitCode = Artisan::call('webhook:simulate');
    $output = Artisan::output();

    // Assert
    expect($exitCode)->toBe(1)
        ->and($output)->toContain('Status: 401')
        ->and($output)->toContain('{"message":"Invalid signature."}');
});
