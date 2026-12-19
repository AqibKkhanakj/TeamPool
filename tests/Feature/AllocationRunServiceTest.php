<?php

use App\Enums\ContributionStatus;
use App\Exceptions\AllocationRunException;
use App\Models\AllocationLine;
use App\Models\AllocationRun;
use App\Models\Contribution;
use App\Models\Pool;
use App\Models\PoolMember;
use App\Models\User;
use App\Services\Allocation\AllocationRunService;
use App\Services\Allocation\AllocationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * @return array{admin: User, fan: User, pool: Pool, members: list<PoolMember>}
 */
function allocationRunFixture(): array
{
    $admin = User::factory()->admin()->create();
    $fan = User::factory()->fan()->create();
    $pool = Pool::factory()->create();
    $members = [
        PoolMember::factory()->create(['pool_id' => $pool->id, 'name' => 'Athlete One', 'weight' => 1]),
        PoolMember::factory()->create(['pool_id' => $pool->id, 'name' => 'Athlete Two', 'weight' => 1]),
        PoolMember::factory()->create(['pool_id' => $pool->id, 'name' => 'Athlete Three', 'weight' => 2]),
    ];

    return compact('admin', 'fan', 'pool', 'members');
}

function paidContribution(User $fan, Pool $pool, int $amountCents, mixed $createdAt = null): Contribution
{
    $createdAt ??= $pool->period_start->copy()->addDays(5);

    return Contribution::factory()->paid()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => $amountCents,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
        'paid_at' => $createdAt,
    ]);
}

test('creates a run from eligible paid contributions and stores a snapshot', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool, 'members' => $members] = allocationRunFixture();
    paidContribution($fan, $pool, 2500);
    paidContribution($fan, $pool, 1500);
    paidContribution($fan, $pool, 6000);
    $service = app(AllocationRunService::class);

    // Act
    $run = $service->createRun($pool->id, $admin);

    // Assert
    expect($run->total_cents)->toBe(10000)
        ->and($run->input_snapshot['total_cents'])->toBe(10000)
        ->and($run->input_snapshot['members'])->toBe([
            ['id' => $members[0]->id, 'weight' => 1],
            ['id' => $members[1]->id, 'weight' => 1],
            ['id' => $members[2]->id, 'weight' => 2],
        ])
        ->and($run->lines->pluck('amount_cents', 'pool_member_id')->all())->toBe([
            $members[0]->id => 2500,
            $members[1]->id => 2500,
            $members[2]->id => 5000,
        ]);
});

test('excludes pending refunded and out of period contributions', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    paidContribution($fan, $pool, 4000);
    Contribution::factory()->pending()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 2000,
        'created_at' => $pool->period_start->copy()->addDays(6),
    ]);
    Contribution::factory()->refunded()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 3000,
        'created_at' => $pool->period_start->copy()->addDays(7),
    ]);
    paidContribution($fan, $pool, 1500, $pool->period_start->copy()->subDay());
    paidContribution($fan, $pool, 1800, $pool->period_end->copy()->addDay());
    $service = app(AllocationRunService::class);

    // Act
    $run = $service->createRun($pool->id, $admin);

    // Assert
    expect($run->total_cents)->toBe(4000);
});

test('isolates contributions and members by pool', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    paidContribution($fan, $pool, 10000);
    $otherPool = Pool::factory()->create();
    PoolMember::factory()->create(['pool_id' => $otherPool->id, 'weight' => 1]);
    paidContribution($fan, $otherPool, 8000);
    $service = app(AllocationRunService::class);

    // Act
    $run = $service->createRun($pool->id, $admin);

    // Assert
    expect($run->pool_id)->toBe($pool->id)
        ->and($run->total_cents)->toBe(10000)
        ->and($service->getCurrentRun($otherPool->id))->toBeNull();
});

test('rejects allocation while the pool period is open', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan] = allocationRunFixture();
    $pool = Pool::factory()->create([
        'period_start' => now()->subDays(5),
        'period_end' => now()->addDay(),
    ]);
    PoolMember::factory()->create(['pool_id' => $pool->id, 'weight' => 1]);
    paidContribution($fan, $pool, 1000, now()->subDay());
    $service = app(AllocationRunService::class);

    // Act
    $create = fn () => $service->createRun($pool->id, $admin);

    // Assert
    expect($create)->toThrow(AllocationRunException::class, 'Allocations are allowed only after the pool period closes.');
});

test('prevents a second current run for the same pool', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    paidContribution($fan, $pool, 10000);
    $service = app(AllocationRunService::class);
    $service->createRun($pool->id, $admin);

    // Act
    $create = fn () => $service->createRun($pool->id, $admin);

    // Assert
    expect($create)->toThrow(AllocationRunException::class, 'This pool already has a current allocation run.')
        ->and(AllocationRun::query()->where('pool_id', $pool->id)->count())->toBe(1);
});

test('includes delayed payments when correcting a run', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    paidContribution($fan, $pool, 7500);
    $delayed = Contribution::factory()->pending()->create([
        'user_id' => $fan->id,
        'pool_id' => $pool->id,
        'amount_cents' => 2500,
        'created_at' => $pool->period_start->copy()->addDays(8),
    ]);
    $service = app(AllocationRunService::class);
    $original = $service->createRun($pool->id, $admin);
    $delayed->update([
        'status' => ContributionStatus::Paid,
        'paid_at' => now(),
    ]);

    // Act
    $correction = $service->correctRun($original->id, $admin, 'Delayed payment confirmed.');

    // Assert
    expect($original->fresh()->total_cents)->toBe(7500)
        ->and($correction->total_cents)->toBe(10000)
        ->and($correction->supersedes_id)->toBe($original->id)
        ->and($correction->reason)->toBe('Delayed payment confirmed.')
        ->and($service->getCurrentRun($pool->id)?->id)->toBe($correction->id);
});

test('excludes refunds that happen after the original run', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    $contribution = paidContribution($fan, $pool, 10000);
    $service = app(AllocationRunService::class);
    $original = $service->createRun($pool->id, $admin);
    $contribution->update([
        'status' => ContributionStatus::Refunded,
        'refunded_at' => now(),
    ]);

    // Act
    $correction = $service->correctRun($original->id, $admin, 'Contribution refunded.');

    // Assert
    expect($correction->total_cents)->toBe(0)
        ->and($correction->lines->sum('amount_cents'))->toBe(0);
});

test('returns run history newest first', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    paidContribution($fan, $pool, 10000);
    $service = app(AllocationRunService::class);
    $original = $service->createRun($pool->id, $admin);
    $correction = $service->correctRun($original->id, $admin, 'Recalculate.');

    // Act
    $history = $service->getRunHistory($pool->id);

    // Assert
    expect($history)->toHaveCount(2)
        ->and($history->first()?->id)->toBe($correction->id)
        ->and($history->last()?->id)->toBe($original->id);
});

test('rejects non admin users', function () {
    // Arrange
    ['fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    $service = app(AllocationRunService::class);

    // Act
    $create = fn () => $service->createRun($pool->id, $fan);

    // Assert
    expect($create)->toThrow(AuthorizationException::class);
});

test('prevents updating or deleting allocation records', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    paidContribution($fan, $pool, 10000);
    $run = app(AllocationRunService::class)->createRun($pool->id, $admin);
    $line = $run->lines->first();

    // Act
    $updateRun = fn () => $run->update(['reason' => 'changed']);
    $deleteRun = fn () => $run->delete();
    $updateLine = fn () => $line?->update(['amount_cents' => 1]);
    $rawUpdate = fn () => DB::table('allocation_runs')->where('id', $run->id)->update(['total_cents' => 1]);

    // Assert
    expect($updateRun)->toThrow(AllocationRunException::class)
        ->and($deleteRun)->toThrow(AllocationRunException::class)
        ->and($updateLine)->toThrow(AllocationRunException::class)
        ->and($rawUpdate)->toThrow(Exception::class);
});

test('rolls back the run when line persistence fails', function () {
    // Arrange
    ['admin' => $admin, 'fan' => $fan, 'pool' => $pool] = allocationRunFixture();
    paidContribution($fan, $pool, 10000);
    $this->mock(AllocationService::class, function ($mock): void {
        $mock->shouldReceive('allocate')->once()->andReturn([999999 => 10000]);
    });
    $service = app(AllocationRunService::class);

    // Act
    $create = fn () => $service->createRun($pool->id, $admin);

    // Assert
    expect($create)->toThrow(Exception::class)
        ->and(AllocationRun::query()->count())->toBe(0)
        ->and(AllocationLine::query()->count())->toBe(0);
});
