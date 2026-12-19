<?php

use App\DTOs\Allocation\AllocationMemberData;
use App\Services\Allocation\AllocationService;

function allocationService(): AllocationService
{
    return new AllocationService;
}

/**
 * @param  array<int, array{0: int, 1?: int|null}>  $members
 * @return list<AllocationMemberData>
 */
function allocationMembers(array $members): array
{
    return array_map(
        fn (array $member): AllocationMemberData => new AllocationMemberData($member[0], $member[1] ?? 0),
        $members,
    );
}

test('distributes the seeded pool example by weight', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 1],
        [2, 1],
        [3, 2],
    ]);

    // Act
    $result = $service->allocate(10000, $members);

    // Assert
    expect($result)->toBe([
        1 => 2500,
        2 => 2500,
        3 => 5000,
    ]);
});

test('uses largest remainder rounding', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 1],
        [2, 2],
    ]);

    // Act
    $result = $service->allocate(10, $members);

    // Assert
    expect($result)->toBe([
        1 => 3,
        2 => 7,
    ])->and(array_sum($result))->toBe(10);
});

test('distributes equally when all weights are zero', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 0],
        [2, 0],
        [3, 0],
    ]);

    // Act
    $result = $service->allocate(10, $members);

    // Assert
    expect($result)->toBe([
        1 => 4,
        2 => 3,
        3 => 3,
    ]);
});

test('treats missing and null weights as zero', function () {
    // Arrange
    $service = allocationService();
    $members = [
        new AllocationMemberData(1),
        new AllocationMemberData(2, null),
        new AllocationMemberData(3, 1),
    ];

    // Act
    $result = $service->allocate(10, $members);

    // Assert
    expect($result)->toBe([
        1 => 0,
        2 => 0,
        3 => 10,
    ]);
});

test('supports mixed weights including zero', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 0],
        [2, 1],
        [3, 1],
    ]);

    // Act
    $result = $service->allocate(100, $members);

    // Assert
    expect($result)->toBe([
        1 => 0,
        2 => 50,
        3 => 50,
    ]);
});

test('breaks remainder ties with the lowest member id', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [3, 1],
        [1, 1],
        [2, 1],
    ]);

    // Act
    $result = $service->allocate(5, $members);

    // Assert
    expect($result)->toBe([
        1 => 2,
        2 => 2,
        3 => 1,
    ]);
});

test('returns an empty array when there are no members', function () {
    // Arrange
    $service = allocationService();
    $members = [];

    // Act
    $result = $service->allocate(10000, $members);

    // Assert
    expect($result)->toBe([]);
});

test('rejects a negative total', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 1],
    ]);

    // Act
    $allocate = fn () => $service->allocate(-1, $members);

    // Assert
    expect($allocate)->toThrow(InvalidArgumentException::class, 'Total cents cannot be negative.');
});

test('rejects a negative weight', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, -1],
    ]);

    // Act
    $allocate = fn () => $service->allocate(100, $members);

    // Assert
    expect($allocate)->toThrow(InvalidArgumentException::class, 'Member weights cannot be negative.');
});

test('rejects duplicate member ids', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 1],
        [1, 2],
    ]);

    // Act
    $allocate = fn () => $service->allocate(100, $members);

    // Assert
    expect($allocate)->toThrow(InvalidArgumentException::class, 'Member IDs must be unique.');
});

test('allocates zero cents to every member when the total is zero', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 1],
        [2, 2],
    ]);

    // Act
    $result = $service->allocate(0, $members);

    // Assert
    expect($result)->toBe([
        1 => 0,
        2 => 0,
    ]);
});

test('returns deterministic results sorted by member id', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [3, 2],
        [1, 1],
        [2, 1],
    ]);

    // Act
    $result = $service->allocate(10000, $members);

    // Assert
    expect($result)->toBe([
        1 => 2500,
        2 => 2500,
        3 => 5000,
    ])->and(array_keys($result))->toBe([1, 2, 3]);
});

test('protects against integer overflow', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, 2],
    ]);

    // Act
    $allocate = fn () => $service->allocate(PHP_INT_MAX, $members);

    // Assert
    expect($allocate)->toThrow(OverflowException::class, 'Allocation calculation overflowed.');
});

test('protects against overflowing weight totals', function () {
    // Arrange
    $service = allocationService();
    $members = allocationMembers([
        [1, PHP_INT_MAX],
        [2, 1],
    ]);

    // Act
    $allocate = fn () => $service->allocate(1, $members);

    // Assert
    expect($allocate)->toThrow(OverflowException::class, 'Allocation calculation overflowed.');
});
