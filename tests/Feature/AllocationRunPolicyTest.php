<?php

use App\Models\AllocationRun;
use App\Models\Pool;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('admins can create view and list allocation runs', function () {
    // Arrange
    $admin = User::factory()->admin()->create();
    $run = AllocationRun::factory()->create([
        'pool_id' => Pool::factory(),
        'created_by' => $admin->id,
    ]);

    // Act
    $create = Gate::forUser($admin)->allows('create', AllocationRun::class);
    $view = Gate::forUser($admin)->allows('view', $run);
    $viewAny = Gate::forUser($admin)->allows('viewAny', AllocationRun::class);
    $correct = Gate::forUser($admin)->allows('correct', $run);

    // Assert
    expect($create)->toBeTrue()
        ->and($view)->toBeTrue()
        ->and($viewAny)->toBeTrue()
        ->and($correct)->toBeTrue();
});

test('fans cannot use allocation run policy abilities', function () {
    // Arrange
    $fan = User::factory()->fan()->create();
    $admin = User::factory()->admin()->create();
    $run = AllocationRun::factory()->create([
        'pool_id' => Pool::factory(),
        'created_by' => $admin->id,
    ]);

    // Act
    $create = Gate::forUser($fan)->allows('create', AllocationRun::class);
    $view = Gate::forUser($fan)->allows('view', $run);
    $viewAny = Gate::forUser($fan)->allows('viewAny', AllocationRun::class);
    $correct = Gate::forUser($fan)->allows('correct', $run);

    // Assert
    expect($create)->toBeFalse()
        ->and($view)->toBeFalse()
        ->and($viewAny)->toBeFalse()
        ->and($correct)->toBeFalse();
});

test('admins cannot correct a superseded allocation run', function () {
    // Arrange
    $admin = User::factory()->admin()->create();
    $pool = Pool::factory()->create();
    $original = AllocationRun::factory()->create([
        'pool_id' => $pool->id,
        'created_by' => $admin->id,
    ]);
    AllocationRun::factory()->create([
        'pool_id' => $pool->id,
        'created_by' => $admin->id,
        'supersedes_id' => $original->id,
    ]);

    // Act
    $correctOriginal = Gate::forUser($admin)->allows('correct', $original->fresh());

    // Assert
    expect($correctOriginal)->toBeFalse();
});
