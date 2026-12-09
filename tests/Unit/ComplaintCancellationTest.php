<?php

use App\Http\Controllers\Api\ComplaintApiController;
use App\Models\Complaint;
use App\Models\ComplaintLog;
use App\Models\House;
use Illuminate\Support\Facades\Route;

/**
 * The resident can withdraw a complaint only while it is still unassigned.
 * These tests exercise the pure guard logic without touching the database.
 */
function canCancelFor(Complaint $complaint, House $house): bool
{
    $method = new ReflectionMethod(ComplaintApiController::class, 'canCancel');
    $method->setAccessible(true);

    return $method->invoke(new ComplaintApiController, $complaint, $house);
}

function makeComplaint(int $houseId, string $status, ?int $employeeId = null): Complaint
{
    $complaint = new Complaint;
    $complaint->house_id = $houseId;
    $complaint->status = $status;
    $complaint->assigned_employee_id = $employeeId;

    return $complaint;
}

function makeHouse(int $id): House
{
    $house = new House;
    $house->id = $id;

    return $house;
}

it('registers a DELETE route for resident cancellation', function () {
    $route = collect(Route::getRoutes()->getRoutes())->first(function ($route) {
        return $route->uri() === 'api/complaints/{id}'
            && in_array('DELETE', $route->methods(), true);
    });

    expect($route)->not->toBeNull();
    expect($route->getActionName())->toContain('ComplaintApiController@cancel');
});

it('allows cancelling an unassigned complaint owned by the resident', function () {
    $house = makeHouse(11);
    $complaint = makeComplaint(11, 'unassigned');

    expect(canCancelFor($complaint, $house))->toBeTrue();
});

it('allows the legacy new status to be cancelled', function () {
    $house = makeHouse(11);
    $complaint = makeComplaint(11, 'new');

    expect(canCancelFor($complaint, $house))->toBeTrue();
});

it('blocks cancellation once a technician is assigned', function () {
    $house = makeHouse(11);
    $complaint = makeComplaint(11, 'unassigned', 7);

    expect(canCancelFor($complaint, $house))->toBeFalse();
});

it('blocks cancellation after work has started', function () {
    $house = makeHouse(11);
    $complaint = makeComplaint(11, 'in_progress');

    expect(canCancelFor($complaint, $house))->toBeFalse();
});

it('blocks cancellation of another resident complaint', function () {
    $house = makeHouse(11);
    $complaint = makeComplaint(99, 'unassigned');

    expect(canCancelFor($complaint, $house))->toBeFalse();
});

it('lists cancelled as a known complaint log action', function () {
    expect(ComplaintLog::getAvailableActions())
        ->toHaveKey('cancelled')
        ->and(ComplaintLog::getAvailableActions()['cancelled'])
        ->toBe('Complaint Cancelled');
});
