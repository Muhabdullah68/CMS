<?php

use App\Http\Controllers\Api\HouseAuthController;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Resolve a private helper on the controller for behaviour-level tests.
 */
function houseAuthCall(string $method, string $key): mixed
{
    $reflection = new ReflectionMethod(HouseAuthController::class, $method);
    $reflection->setAccessible(true);

    return $reflection->invoke(new HouseAuthController, $key);
}

function clearLoginThrottle(string $key): void
{
    RateLimiter::clear($key.':failures');
    RateLimiter::clear($key.':lock');
}

/**
 * The fifth failure must lock for a full 15 seconds even when the attempts
 * arrive slowly (they are remembered for 15 minutes), then reset so the
 * resident gets five fresh tries afterwards.
 */
it('locks for a full 15 seconds on the fifth failure and resets the count', function () {
    $key = 'house-login:test|127.0.0.1';
    clearLoginThrottle($key);

    for ($attempt = 1; $attempt <= 4; $attempt++) {
        $response = houseAuthCall('failedLoginResponse', $key);
        expect($response->getStatusCode())->toBe(401);
        expect($response->getData(true)['attempts_remaining'])->toBe(5 - $attempt);
    }

    $lock = houseAuthCall('failedLoginResponse', $key);
    expect($lock->getStatusCode())->toBe(429);

    $retryAfter = $lock->getData(true)['retry_after'];
    expect($retryAfter)->toBeGreaterThanOrEqual(14);
    expect($retryAfter)->toBeLessThanOrEqual(15);

    expect(houseAuthCall('cooldownActive', $key))->toBeTrue();
    expect(RateLimiter::attempts($key.':failures'))->toBe(0);

    clearLoginThrottle($key);
});

it('allows a fresh set of attempts after the cooldown clears', function () {
    $key = 'house-login:test|127.0.0.1';
    clearLoginThrottle($key);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        houseAuthCall('failedLoginResponse', $key);
    }

    expect(houseAuthCall('cooldownActive', $key))->toBeTrue();

    // Simulate the 15 second window elapsing.
    RateLimiter::clear($key.':lock');

    expect(houseAuthCall('cooldownActive', $key))->toBeFalse();

    $response = houseAuthCall('failedLoginResponse', $key);
    expect($response->getStatusCode())->toBe(401);
    expect($response->getData(true)['attempts_remaining'])->toBe(4);

    clearLoginThrottle($key);
});

it('reports the remaining cooldown seconds', function () {
    $key = 'house-login:test|127.0.0.1';
    clearLoginThrottle($key);

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        houseAuthCall('failedLoginResponse', $key);
    }

    expect(houseAuthCall('cooldownRemaining', $key))
        ->toBeGreaterThanOrEqual(14)
        ->toBeLessThanOrEqual(15);

    clearLoginThrottle($key);
});
