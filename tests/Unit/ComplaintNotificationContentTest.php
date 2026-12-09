<?php

use App\Models\Complaint;
use App\Models\Designation;
use App\Models\Employee;
use App\Notifications\ComplaintStatusUpdated;

function notificationComplaint(string $status = 'in_progress'): Complaint
{
    $complaint = new Complaint;
    $complaint->id = 132750;
    $complaint->title = 'Mason / Allominuioum work';
    $complaint->status = $status;
    $complaint->created_at = \Carbon\Carbon::parse('2026-12-09 10:00:00');

    return $complaint;
}

function notificationEmployee(): Employee
{
    $employee = new Employee;
    $employee->name = 'Kamran Khan';
    $employee->phone = '03001111111';

    $designation = new Designation;
    $designation->name = 'Mason';
    $employee->setRelation('designation', $designation);

    return $employee;
}

it('builds a specific title and technician message for an assignment', function () {
    $complaint = notificationComplaint('in_progress');
    $complaint->setRelation('assignedEmployee', notificationEmployee());

    $notification = new ComplaintStatusUpdated($complaint, 'in_progress');
    $data = $notification->toArray(new stdClass);

    expect($data['title'])->toContain('CMP-202612-132750');
    expect($data['title'])->toContain('In Progress');
    expect($data['message'])->toContain('Mason / Allominuioum work');
    expect($data['message'])->toContain('Work has started');
    expect($data['message'])->toContain('Kamran Khan');
    expect($data['message'])->toContain('03001111111');
    expect($data['ticket_number'])->toBe('CMP-202612-132750');
    expect($data['status_label'])->toBe('In Progress');
    expect($data['route'])->toBe('/complaint-tracking');
});

it('uses technician-assigned wording for an assignment event', function () {
    $complaint = notificationComplaint('in_progress');
    $complaint->setRelation('assignedEmployee', notificationEmployee());

    $notification = new ComplaintStatusUpdated($complaint, 'in_progress', 'Please call before visiting.', 'assigned');
    $data = $notification->toArray(new stdClass);

    expect($data['title'])->toContain('Technician Assigned');
    expect($data['message'])->toContain('has been assigned to');
    expect($data['message'])->toContain('Kamran Khan');
    expect($data['message'])->toContain('Office remarks: Please call before visiting.');
});

it('builds an addressed message and keeps office remarks', function () {
    $complaint = notificationComplaint('resolved');

    $notification = new ComplaintStatusUpdated($complaint, 'resolved', 'Work completed and checked.');
    $data = $notification->toArray(new stdClass);

    expect($data['title'])->toContain('Addressed');
    expect($data['message'])->toContain('has been addressed');
    expect($data['message'])->toContain('share your feedback');
    expect($data['message'])->toContain('Work completed and checked.');
});

it('falls back to a readable label when the status is empty', function () {
    // A Complaint model always resolves a null status to "unassigned" via its
    // accessor, so use a bare object to reach the truly empty-status branch.
    $complaint = new stdClass;
    $complaint->id = 132750;
    $complaint->ticket_number = '';

    $notification = new ComplaintStatusUpdated($complaint, null);
    $data = $notification->toArray(new stdClass);

    expect($data['status_label'])->toBe('Status Updated');
    expect($data['title'])->not->toContain('changed to');
    expect($data['message'])->not->toContain('Status changed to');
});

it('maps numeric status ids back to readable keys', function () {
    $complaint = notificationComplaint('resolved');

    $notification = new ComplaintStatusUpdated($complaint, Complaint::STATUS_RESOLVED);
    $data = $notification->toArray(new stdClass);

    expect($data['status'])->toBe('resolved');
    expect($data['status_label'])->toBe('Addressed');
});

it('includes ticket, status and route in the FCM payload', function () {
    $complaint = notificationComplaint('assigned');
    $complaint->setRelation('assignedEmployee', notificationEmployee());

    $notification = new ComplaintStatusUpdated($complaint, 'assigned', null, 'assigned');
    $payload = $notification->toFcm(new stdClass);

    expect($payload['title'])->toContain('CMP-202612-132750');
    expect($payload['body'])->toContain('Kamran Khan');
    expect($payload['data']['complaint_id'])->toBe('132750');
    expect($payload['data']['ticket_number'])->toBe('CMP-202612-132750');
    expect($payload['data']['status_label'])->toBe('Technician Assigned');
    expect($payload['data']['route'])->toBe('/complaint-tracking');
});
