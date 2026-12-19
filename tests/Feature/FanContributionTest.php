<?php

use App\Models\Contribution;
use App\Models\Pool;
use App\Models\User;

test('unauthenticated users cannot access my contributions', function () {
    // Arrange
    $url = '/my-contributions';

    // Act
    $response = $this->getJson($url);

    // Assert
    $response->assertUnauthorized();
});

test('non-fan users cannot access my contributions', function () {
    // Arrange
    $admin = User::factory()->admin()->create();

    // Act
    $response = $this->actingAs($admin)->getJson('/my-contributions');

    // Assert
    $response->assertForbidden();
});

test('fans can retrieve only their own contributions', function () {
    // Arrange
    $fan = User::factory()->fan()->create();
    $otherFan = User::factory()->fan()->create();
    $pool = Pool::factory()->create(['name' => 'December Pool']);

    Contribution::factory()->paid()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 2500,
        'created_at' => '2026-12-10 12:00:00',
    ]);
    Contribution::factory()->paid()->create([
        'user_id' => $otherFan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 9000,
        'created_at' => '2026-12-11 12:00:00',
    ]);

    // Act
    $response = $this->actingAs($fan)->getJson('/my-contributions');

    // Assert
    $response->assertOk()
        ->assertExactJson([
            [
                'amount_cents' => 2500,
                'date' => '2026-12-10',
                'status' => 'paid',
                'pool_name' => 'December Pool',
            ],
        ]);
});

test('pending contributions are excluded', function () {
    // Arrange
    $fan = User::factory()->fan()->create();
    $pool = Pool::factory()->create(['name' => 'December Pool']);

    Contribution::factory()->pending()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 1500,
        'created_at' => '2026-12-09 12:00:00',
    ]);
    Contribution::factory()->paid()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 2500,
        'created_at' => '2026-12-10 12:00:00',
    ]);

    // Act
    $response = $this->actingAs($fan)->getJson('/my-contributions');

    // Assert
    $response->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.amount_cents', 2500)
        ->assertJsonPath('0.status', 'paid');
});

test('paid and refunded contributions are included', function () {
    // Arrange
    $fan = User::factory()->fan()->create();
    $pool = Pool::factory()->create(['name' => 'December Pool']);

    Contribution::factory()->paid()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 2500,
        'created_at' => '2026-12-10 12:00:00',
    ]);
    Contribution::factory()->refunded()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 1800,
        'created_at' => '2026-12-08 12:00:00',
    ]);

    // Act
    $response = $this->actingAs($fan)->getJson('/my-contributions');

    // Assert
    $response->assertOk()
        ->assertExactJson([
            [
                'amount_cents' => 2500,
                'date' => '2026-12-10',
                'status' => 'paid',
                'pool_name' => 'December Pool',
            ],
            [
                'amount_cents' => 1800,
                'date' => '2026-12-08',
                'status' => 'refunded',
                'pool_name' => 'December Pool',
            ],
        ]);
});

test('changing url or query parameters cannot expose another fans contributions', function () {
    // Arrange
    $fan = User::factory()->fan()->create();
    $otherFan = User::factory()->fan()->create();
    $pool = Pool::factory()->create(['name' => 'December Pool']);

    Contribution::factory()->paid()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 2500,
        'created_at' => '2026-12-10 12:00:00',
    ]);
    Contribution::factory()->paid()->create([
        'user_id' => $otherFan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 9000,
        'created_at' => '2026-12-11 12:00:00',
    ]);

    // Act
    $queryResponse = $this->actingAs($fan)->getJson('/my-contributions?user_id='.$otherFan->id);
    $pathResponse = $this->actingAs($fan)->getJson('/my-contributions/'.$otherFan->id);

    // Assert
    $queryResponse->assertOk()
        ->assertExactJson([
            [
                'amount_cents' => 2500,
                'date' => '2026-12-10',
                'status' => 'paid',
                'pool_name' => 'December Pool',
            ],
        ]);
    $pathResponse->assertNotFound();
});

test('the response contains exactly the four permitted contribution fields', function () {
    // Arrange
    $fan = User::factory()->fan()->create();
    $pool = Pool::factory()->create(['name' => 'December Pool']);

    Contribution::factory()->paid()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 2500,
        'created_at' => '2026-12-10 12:00:00',
    ]);

    // Act
    $response = $this->actingAs($fan)->getJson('/my-contributions');

    // Assert
    $response->assertOk();

    $payload = $response->json();

    expect($payload)->toBeArray()
        ->and($payload)->toHaveCount(1)
        ->and(array_keys($payload[0]))->toBe([
            'amount_cents',
            'date',
            'status',
            'pool_name',
        ])
        ->and($payload[0])->not->toHaveKeys([
            'id',
            'public_id',
            'user_id',
            'pool_id',
            'email',
            'weight',
            'allocation_amount',
        ]);
});

test('fans without contributions receive an empty array', function () {
    // Arrange
    $fan = User::factory()->fan()->create();

    // Act
    $response = $this->actingAs($fan)->getJson('/my-contributions');

    // Assert
    $response->assertOk()
        ->assertExactJson([]);
});
