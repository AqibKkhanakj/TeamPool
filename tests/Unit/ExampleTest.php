<?php

test('that true is true', function () {
    // Arrange
    $value = true;

    // Act
    $result = $value;

    // Assert
    expect($result)->toBeTrue();
});
