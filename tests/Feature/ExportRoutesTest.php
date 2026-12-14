<?php

use App\Models\Complaint;
use Illuminate\Support\Facades\Route;

it('registers the complaint export routes', function () {
    expect(Route::has('admin.complaints.export'))->toBeTrue();
    expect(Route::has('admin.complaints.export.status'))->toBeTrue();
    expect(Route::has('admin.complaints.export.download'))->toBeTrue();

    $export = Route::getRoutes()->getByName('admin.complaints.export');

    // The export routes must be declared before the resource route so that
    // /admin/complaints/export is not captured as the {complaint} show route.
    expect($export->uri())->toBe('admin/complaints/export');
});

it('lists the maintenance performa status only once', function () {
    $labels = array_values(Complaint::getStatuses());
    $counts = array_count_values($labels);

    expect($counts['Maintenance Performa'] ?? 0)->toBe(1);
    expect($counts['Store N/A'] ?? 0)->toBe(1);
});
