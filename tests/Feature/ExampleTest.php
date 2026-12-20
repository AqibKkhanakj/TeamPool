<?php

test('returns a successful response', function () {
    // Arrange
    $url = route('home');

    // Act
    $response = $this->get($url);

    // Assert
    $response->assertRedirect('/login');
});
