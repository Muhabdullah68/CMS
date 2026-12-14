<?php

use App\Models\Complaint;

it('removes the deprecated complaint status constants', function () {
    $reflection = new ReflectionClass(Complaint::class);

    expect($reflection->hasConstant('STATUS_WORK_PRICED_PERFORMA'))->toBeFalse();
    expect($reflection->hasConstant('STATUS_MAINT_PRICED_PERFORMA'))->toBeFalse();
    expect($reflection->hasConstant('STATUS_BARRACK_DAMAGES'))->toBeFalse();
});

it('no longer maps the removed status ids', function () {
    $map = Complaint::getStatusIdMap();

    expect($map)->not->toContain('work_priced_performa');
    expect($map)->not->toContain('maint_priced_performa');
    expect($map)->not->toContain('barrack_damages');

    expect($map)->not->toHaveKey(6);
    expect($map)->not->toHaveKey(7);
    expect($map)->not->toHaveKey(10);
});

it('keeps the supported status ids intact', function () {
    $keyMap = Complaint::getStatusKeyToIdMap();

    expect($keyMap['unassigned'] ?? null)->toBe(Complaint::STATUS_UNASSIGNED);
    expect($keyMap['assigned'] ?? null)->toBe(Complaint::STATUS_ASSIGNED);
    expect($keyMap['in_progress'] ?? null)->toBe(Complaint::STATUS_IN_PROGRESS);
    expect($keyMap['resolved'] ?? null)->toBe(Complaint::STATUS_RESOLVED);
    expect($keyMap['work_performa'] ?? null)->toBe(Complaint::STATUS_WORK_PERFORMA);
    expect($keyMap['maint_performa'] ?? null)->toBe(Complaint::STATUS_MAINT_PERFORMA);
    expect($keyMap['product_na'] ?? null)->toBe(Complaint::STATUS_PRODUCT_NA);
    expect($keyMap['un_authorized'] ?? null)->toBe(Complaint::STATUS_UN_AUTHORIZED);
    expect($keyMap['door_lock'] ?? null)->toBe(Complaint::STATUS_DOOR_LOCK);
});

it('uses the simplified status labels', function () {
    $labels = Complaint::getStatuses();

    expect($labels['maintenance_performa'])->toBe('Maintenance Performa');
    expect($labels['product_na'])->toBe('Store N/A');
    expect($labels['resolved'])->toBe('Addressed');

    // Statuses 4 and 5 are presented as one combined entry.
    expect($labels)->not->toHaveKey('work_performa');
    expect($labels)->not->toHaveKey('maint_performa');

    expect($labels)->not->toHaveKey('work_priced_performa');
    expect($labels)->not->toHaveKey('maint_priced_performa');
    expect($labels)->not->toHaveKey('barrack_damages');
});

it('renders performa and resolved statuses with combined user-facing labels', function () {
    $complaint = new Complaint;

    $complaint->status = 'work_performa';
    expect($complaint->status)->toBe('work_performa');
    expect($complaint->status_display)->toBe('Maintenance Performa');

    $complaint->status = 'maint_performa';
    expect($complaint->status_display)->toBe('Maintenance Performa');

    $complaint->status = 'resolved';
    expect($complaint->status_display)->toBe('Addressed');
});

it('maps the combined maintenance performa filter to both raw status ids', function () {
    expect(Complaint::rawStatusIdsForKey('maintenance_performa'))
        ->toBe([Complaint::STATUS_WORK_PERFORMA, Complaint::STATUS_MAINT_PERFORMA]);
    expect(Complaint::rawStatusIdsForKey('work_performa'))
        ->toBe([Complaint::STATUS_WORK_PERFORMA, Complaint::STATUS_MAINT_PERFORMA]);
    expect(Complaint::rawStatusIdsForKey('maint_performa'))
        ->toBe([Complaint::STATUS_WORK_PERFORMA, Complaint::STATUS_MAINT_PERFORMA]);
});

it('labels complaint sources as web or mobile app', function () {
    $complaint = new Complaint;

    $complaint->created_via = 'app';
    expect($complaint->source_label)->toBe('Mobile App');
    expect($complaint->source_key)->toBe('app');

    $complaint->created_via = 'web';
    expect($complaint->source_label)->toBe('Web');
    expect($complaint->source_key)->toBe('web');

    $complaint->created_via = null;
    expect($complaint->source_label)->toBe('Web');
    expect($complaint->source_key)->toBe('web');
});

it('maps performa and store-na statuses to in_progress for the app', function () {
    $complaint = new Complaint;

    $complaint->status = 'maint_performa';
    expect($complaint->mapped_status)->toBe('in_progress');

    $complaint->status = 'product_na';
    expect($complaint->mapped_status)->toBe('in_progress');

    $complaint->status = 'door_lock';
    expect($complaint->mapped_status)->toBe('door_lock');
});

it('falls back to unassigned for removed or unknown status keys', function () {
    $complaint = new Complaint;

    $complaint->status = 'barrack_damages';
    expect($complaint->status)->toBe('unassigned');

    $complaint->status = 'work_priced_performa';
    expect($complaint->status)->toBe('unassigned');

    $complaint->status = 'maint_priced_performa';
    expect($complaint->status)->toBe('unassigned');
});
