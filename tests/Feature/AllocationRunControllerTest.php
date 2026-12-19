<?php

use App\Models\AllocationRun;
use App\Models\Contribution;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\User;

/**
 * @return array{admin: User, fan: User, pool: Pool}
 */
function allocationRunHttpFixture(): array
{
    $admin = User::factory()->admin()->create();
    $fan = User::factory()->fan()->create();
    $pool = Pool::factory()->create();

    PoolMember::factory()->create(['pool_id' => $pool->id, 'weight' => 1]);
    PoolMember::factory()->create(['pool_id' => $pool->id, 'weight' => 1]);
    PoolMember::factory()->create(['pool_id' => $pool->id, 'weight' => 2]);

    Contribution::factory()->paid()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 10000,
        'created_at' => $pool->period_start->copy()->addDays(5),
        'paid_at' => $pool->period_start->copy()->addDays(5),
    ]);

    return compact('admin', 'fan', 'pool');
}

test('guests cannot access allocation run endpoints', function () {
    // Arrange
    ['pool' => $pool] = allocationRunHttpFixture();

    // Act
    $store = $this->postJson('/admin/allocation-runs', ['pool_id' => $pool->id]);
    $current = $this->getJson("/admin/pools/{$pool->id}/allocation-runs/current");

    // Assert
    $store->assertUnauthorized();
    $current->assertUnauthorized();
});

test('fans cannot create or view allocation runs', function () {
    // Arrange
    ['fan' => $fan, 'pool' => $pool] = allocationRunHttpFixture();

    // Act
    $store = $this->actingAs($fan)->postJson('/admin/allocation-runs', ['pool_id' => $pool->id]);
    $history = $this->actingAs($fan)->getJson("/admin/pools/{$pool->id}/allocation-runs/history");

    // Assert
    $store->assertForbidden();
    $history->assertForbidden();
});

test('store requires a pool id', function () {
    // Arrange
    ['admin' => $admin] = allocationRunHttpFixture();

    // Act
    $response = $this->actingAs($admin)->postJson('/admin/allocation-runs', []);

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['pool_id']);
});

test('admin can create the current allocation run', function () {
    // Arrange
    ['admin' => $admin, 'pool' => $pool] = allocationRunHttpFixture();

    // Act
    $response = $this->actingAs($admin)->postJson('/admin/allocation-runs', [
        'pool_id' => $pool->id,
    ]);

    // Assert
    $response->assertCreated()
        ->assertJsonPath('pool_id', $pool->id)
        ->assertJsonPath('total_cents', 10000);
    expect(AllocationRun::query()->where('pool_id', $pool->id)->count())->toBe(1);
});

test('duplicate allocation runs are rejected', function () {
    // Arrange
    ['admin' => $admin, 'pool' => $pool] = allocationRunHttpFixture();
    $this->actingAs($admin)->postJson('/admin/allocation-runs', ['pool_id' => $pool->id])->assertCreated();

    // Act
    $response = $this->actingAs($admin)->postJson('/admin/allocation-runs', [
        'pool_id' => $pool->id,
    ]);

    // Assert
    $response->assertUnprocessable()
        ->assertJsonPath('message', 'This pool already has a current allocation run.');
});

test('correction requires a non empty reason', function () {
    // Arrange
    ['admin' => $admin, 'pool' => $pool] = allocationRunHttpFixture();
    $runId = $this->actingAs($admin)->postJson('/admin/allocation-runs', [
        'pool_id' => $pool->id,
    ])->json('id');

    // Act
    $response = $this->actingAs($admin)->postJson("/admin/allocation-runs/{$runId}/correct", [
        'reason' => '   ',
    ]);

    // Assert
    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['reason']);
});

test('admin can correct the current run and read current and history endpoints', function () {
    // Arrange
    ['admin' => $admin, 'pool' => $pool] = allocationRunHttpFixture();
    $originalId = $this->actingAs($admin)->postJson('/admin/allocation-runs', [
        'pool_id' => $pool->id,
    ])->json('id');

    // Act
    $correction = $this->actingAs($admin)->postJson("/admin/allocation-runs/{$originalId}/correct", [
        'reason' => 'Recalculate after review.',
    ]);
    $current = $this->actingAs($admin)->getJson("/admin/pools/{$pool->id}/allocation-runs/current");
    $history = $this->actingAs($admin)->getJson("/admin/pools/{$pool->id}/allocation-runs/history");

    // Assert
    $correction->assertCreated()
        ->assertJsonPath('supersedes_id', $originalId)
        ->assertJsonPath('reason', 'Recalculate after review.');
    $current->assertOk()
        ->assertJsonPath('id', $correction->json('id'));
    $history->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.id', $correction->json('id'))
        ->assertJsonPath('1.id', $originalId);
});

test('current endpoint is isolated to the requested pool', function () {
    // Arrange
    ['admin' => $admin, 'pool' => $pool] = allocationRunHttpFixture();
    $otherPool = Pool::factory()->create();
    $this->actingAs($admin)->postJson('/admin/allocation-runs', ['pool_id' => $pool->id])->assertCreated();

    // Act
    $response = $this->actingAs($admin)->getJson("/admin/pools/{$otherPool->id}/allocation-runs/current");

    // Assert
    $response->assertNotFound();
});
