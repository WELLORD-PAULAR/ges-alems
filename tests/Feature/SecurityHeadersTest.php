<?php

test('responses include baseline security headers', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    expect($response->headers->has('X-Powered-By'))->toBeFalse();
});

test('error pages include baseline security headers', function () {
    config(['app.debug' => false]);

    $response = $this->get('/missing-security-header-page');

    $response->assertNotFound()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

    expect($response->headers->has('X-Powered-By'))->toBeFalse();
});

test('the application runs on Philippine time', function () {
    expect(config('app.timezone'))->toBe('Asia/Manila');
});
