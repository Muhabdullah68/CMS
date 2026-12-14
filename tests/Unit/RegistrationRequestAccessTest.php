<?php

use App\Http\Controllers\Admin\RegistrationRequestController;
use App\Http\Controllers\Api\HouseAuthController;
use App\Models\House;
use App\Models\RegistrationRequest;

/**
 * Invoke a private helper without touching the database.
 */
function accessCall(string $class, string $method, mixed ...$arguments): mixed
{
    $reflection = new ReflectionMethod($class, $method);
    $reflection->setAccessible(true);

    return $reflection->invoke(new $class, ...$arguments);
}

it('treats the same person as the same applicant regardless of case or spacing', function () {
    $first = new RegistrationRequest([
        'username' => 'Resident.One',
        'cnic' => '3520212345678',
        'mobile_primary' => '03001234567',
    ]);

    $second = new RegistrationRequest([
        'username' => ' resident.one ',
        'mobile_primary' => '03119999999',
    ]);

    expect(accessCall(RegistrationRequestController::class, 'isSameApplicant', $first, $second))
        ->toBeTrue();
});

it('keeps two different residents apart when comparing applicants', function () {
    $first = new RegistrationRequest([
        'username' => 'resident.one',
        'cnic' => '3520212345678',
        'mobile_primary' => '03001234567',
    ]);

    $second = new RegistrationRequest([
        'username' => 'resident.two',
        'cnic' => '3520299999999',
        'mobile_primary' => '03119999999',
    ]);

    expect(accessCall(RegistrationRequestController::class, 'isSameApplicant', $first, $second))
        ->toBeFalse();
});

it('recognises the active house row that belongs to a registration', function () {
    $registration = new RegistrationRequest([
        'registration_no' => 'CMP-202612-000001',
        'username' => 'resident.one',
        'cnic' => '3520212345678',
        'mobile_primary' => '03001234567',
    ]);

    $house = new House([
        'registration_no' => 'CMP-202612-000001',
        'username' => 'RESIDENT.ONE',
        'mobile_primary' => '03001234567',
    ]);

    expect(accessCall(RegistrationRequestController::class, 'houseBelongsToRegistration', $registration, $house))
        ->toBeTrue();
});

it('does not claim another resident house for a registration', function () {
    $registration = new RegistrationRequest([
        'username' => 'resident.one',
        'cnic' => '3520212345678',
        'mobile_primary' => '03001234567',
    ]);

    $house = new House([
        'username' => 'resident.two',
        'cnic' => '3520299999999',
        'mobile_primary' => '03119999999',
    ]);

    expect(accessCall(RegistrationRequestController::class, 'houseBelongsToRegistration', $registration, $house))
        ->toBeFalse();
});

it('returns a clear message for a resident whose registration was rejected', function () {
    /** @var \Illuminate\Http\JsonResponse $response */
    $response = accessCall(HouseAuthController::class, 'rejectedLoginResponse', 'CMP-202612-000001');

    expect($response->getStatusCode())->toBe(403);
    expect($response->getData(true))->toMatchArray([
        'success' => false,
        'status' => 'rejected',
        'registration_no' => 'CMP-202612-000001',
    ]);
    expect($response->getData(true)['message'])->toContain('rejected');
});
