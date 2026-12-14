<?php

use App\Models\Complaint;
use App\Services\Complaints\ComplaintFilterService;

/**
 * Build a minimal global-access user so the location filter returns early
 * without needing a database connection or the role relationship.
 */
function complaintFilterAdminUser(): object
{
    return new class
    {
        public int $id = 1;

        public array $city_ids = [];

        public array $sector_ids = [];

        public object $role;

        public function __construct()
        {
            $this->role = (object) ['role_name' => 'admin'];
        }
    };
}

it('maps the combined maintenance performa filter to both raw status ids', function () {
    $service = new ComplaintFilterService;

    $query = $service->apply(
        Complaint::query(),
        ['status' => 'maintenance_performa'],
        complaintFilterAdminUser()
    );

    expect($query->getBindings())
        ->toContain(Complaint::STATUS_WORK_PERFORMA)
        ->toContain(Complaint::STATUS_MAINT_PERFORMA);
});

it('maps a plain status key to its raw status id', function () {
    $service = new ComplaintFilterService;

    $query = $service->apply(
        Complaint::query(),
        ['status' => 'resolved'],
        complaintFilterAdminUser()
    );

    expect($query->getBindings())->toContain(Complaint::STATUS_RESOLVED);
});

it('filters complaints by the mobile app source', function () {
    $service = new ComplaintFilterService;

    $query = $service->apply(
        Complaint::query(),
        ['source' => 'app'],
        complaintFilterAdminUser()
    );

    expect($query->toSql())->toContain('created_via');
    expect($query->getBindings())->toContain('app');
});

it('treats web as everything that is not the mobile app', function () {
    $service = new ComplaintFilterService;

    $query = $service->apply(
        Complaint::query(),
        ['source' => 'web'],
        complaintFilterAdminUser()
    );

    expect($query->toSql())->toContain('created_via');
    // The web filter uses a null check plus "!= app", so it still binds "app".
    expect($query->getBindings())->toContain('app');
});

it('applies both the card status and the dashboard status filter as an intersection', function () {
    $service = new ComplaintFilterService;

    $query = $service->apply(
        Complaint::query(),
        [
            'status' => 'assigned',
            'complaint_status' => ['in_progress'],
        ],
        complaintFilterAdminUser()
    );

    expect($query->getBindings())
        ->toContain(Complaint::STATUS_ASSIGNED)
        ->toContain(Complaint::STATUS_IN_PROGRESS);
});
