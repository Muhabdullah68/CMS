<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Employee;
use App\Models\ComplaintSpare;
use App\Models\Spare;
use App\Models\ComplaintCategory;
use App\Models\City;
use App\Models\Sector;
use Illuminate\Support\Facades\Schema;
use App\Models\House;
use App\Models\SpareApprovalPerforma;
use App\Models\SpareApprovalItem;
use App\Models\ComplaintLog;
use App\Services\Complaints\ComplaintExportService;
use App\Services\Export\ExportJobStore;
use App\Services\Export\XlsxExporter;
use App\Traits\LocationFilterTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class ComplaintController extends Controller
{
    use LocationFilterTrait;
    public function __construct()
    {
        // Middleware is applied in routes
    }

    /**
     * Display a listing of complaints
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Complaint::with(['house', 'unit', 'category', 'complaintTitle', 'assignedEmployee', 'city', 'sector', 'spareParts.spare', 'spareApprovals']);

        // Apply location-based filtering
        app(\App\Services\Complaints\ComplaintFilterService::class)->apply($query, $request->all(), $user);
        // Order by ID descending (3, 2, 1...) - newest/highest ID first
        // Clear any existing orders and set explicit descending order
        $query->with(['assignedEmployee.designation', 'house', 'unit', 'category', 'subCategory', 'complaintTitle', 'city.cme', 'sector.cme', 'logs.actionBy'])
            ->reorder()
            ->orderBy('complaints.id', 'desc');
        if ($request->has('export_all')) {
            $params = $request->query();
            unset($params['export_all']);

            return redirect()->route('admin.complaints.export', $params);
        }

        $complaints = $query->paginate(20)->withQueryString();

        // Filter employees by location
        $employeesQuery = Employee::where('status', 1)->with(['designation']);
        $this->filterEmployeesByLocation($employeesQuery, $user);
        $employees = $employeesQuery->get();

        $categories = Schema::hasTable('complaint_categories')
            ? ComplaintCategory::where('status', 1)->orderBy('name')->pluck('name', 'id')
            : collect();

        $subCategories = Schema::hasTable('sub_categories')
            ? \App\Models\SubCategory::where('status', 1)->orderBy('name', 'asc')->get()
            : collect();

        return view('admin.complaints.index', compact('complaints', 'employees', 'categories', 'subCategories'));
    }

    /**
     * Show the form for creating a new complaint
     */
    public function create()
    {

        $employeesQuery = Employee::where('status', 1)->with(['designation'])->orderBy('name');
        $this->filterEmployeesByLocation($employeesQuery, Auth::user());
        $employees = $employeesQuery->get();
        $categories = Schema::hasTable('complaint_categories')
            ? ComplaintCategory::where('status', 1)->orderBy('name')->pluck('name', 'id')
            : collect();

        // Get cities and sectors for dropdowns
        $citiesQuery = City::where('status', 1)->orderBy('id', 'asc');
        $userCityIds = $this->getUserCityIds(Auth::user());
        if ($userCityIds !== null) {
            $citiesQuery->whereIn('id', $userCityIds);
        }
        $cities = Schema::hasTable('cities') ? $citiesQuery->get() : collect();

        $sectors = collect(); // Will be loaded dynamically based on city selection

        // Auto-select GE Group and Node for any user who has them assigned
        $defaultCityId = null;
        $defaultSectorId = null;
        $authUser = Auth::user();
        if ($authUser) {
            $defaultCityId = !empty($authUser->city_ids) ? $authUser->city_ids[0] : null;
            $defaultSectorId = !empty($authUser->sector_ids) ? $authUser->sector_ids[0] : null;
        }

        // Houses loaded dynamically via AJAX (Select2)
        $houses = collect();

        return view('admin.complaints.create', compact('employees', 'categories', 'cities', 'sectors', 'defaultCityId', 'defaultSectorId', 'houses'));
    }

    /**
     * Store a newly created complaint
     */
    /**
     * Store a newly created complaint
     */
    public function store(Request $request)
    {
        // Debug: Log the request data
        Log::info('Complaint creation request', [
            'all_data' => $request->all(),
            'method' => $request->method(),
        ]);

        // Detect multi-complaint mode (new form sends complaints[] array)
        if ($request->has('complaints') && is_array($request->complaints)) {
            return $this->storeMultiple($request);
        }

        // Legacy single-complaint mode (backward compatible)
        $data = $request->all();
        if (isset($data['complaint_title_id']) && $data['complaint_title_id'] === 'other') {
            $data['complaint_title_id'] = null;
        }

        $validator = Validator::make($data, [
            'category' => 'required|exists:complaint_categories,id',
            'complaint_title_id' => 'required_without_all:title_other,title|nullable|exists:complaint_titles,id,deleted_at,NULL',
            'title_other' => 'required_without:complaint_title_id|nullable|string|max:255',
            'title' => 'nullable|string|max:255',
            'priority' => 'required|in:normal,emergency',
            'availability_time' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'assigned_employee_id' => 'nullable|exists:employees,id',
            'city_id' => 'nullable|exists:cities,id',
            'sector_id' => 'nullable|exists:sectors,id',
            'house_id' => 'required|exists:houses,id',
        ], [
            'complaint_title_id.required_without_all' => 'Complaint Type is required.',
            'title_other.required_without' => 'Custom Complaint Type is required when "Other" is selected.',
        ], [
            'category' => 'Category',
            'house_id' => 'House Number',
            'priority' => 'Priority',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            $rawTitleId = $request->complaint_title_id;
            $complaintTitleId = (is_numeric($rawTitleId) && (int) $rawTitleId > 0) ? (int) $rawTitleId : null;
            $customTitle = null;

            if (!$complaintTitleId) {
                $rawTitleOther = $request->title_other ?? $request->title ?? null;
                if (is_array($rawTitleOther)) {
                    $rawTitleOther = end($rawTitleOther);
                }
                $customTitle = is_string($rawTitleOther) ? trim($rawTitleOther) : null;
                if ($customTitle && strtolower($customTitle) === 'other') {
                    $customTitle = null;
                }
            }

            $assignedEmpId = $request->assigned_employee_id ?: null;
            $complaintStatus = $assignedEmpId ? Complaint::STATUS_IN_PROGRESS : Complaint::STATUS_UNASSIGNED;

            $complaint = Complaint::create([
                'complaint_title_id' => $complaintTitleId,
                'title' => $customTitle,
                'house_id' => $request->house_id ?: null,
                'city_id' => $request->city_id ?: null,
                'sector_id' => $request->sector_id ?: null,
                'category_id' => $request->category,
                'sub_category_id' => $request->sub_category_id ?: null,
                'priority' => $request->priority,
                'availability_time' => $request->availability_time,
                'description' => $request->description,
                'assigned_employee_id' => $assignedEmpId,
                'status' => $complaintStatus,
            ]);

            $currentEmployee = Employee::first();
            if ($currentEmployee) {
                $creatorName = auth()->user()->name ?? auth()->user()->username ?? 'Staff';
                ComplaintLog::create([
                    'complaint_id' => $complaint->id,
                    'action_by' => $currentEmployee->id,
                    'action' => 'created',
                    'remarks' => 'Complaint created by ' . $creatorName,
                ]);
            }

            DB::commit();

            return redirect()->route('admin.complaints.index')
                ->with('success', 'Complaint created successfully.')
                ->with('print_complaint_id', $complaint->id);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create complaint: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Store multiple complaints for the same house (multi-complaint form)
     */
    private function storeMultiple(Request $request)
    {
        $complaintsData = $request->complaints ?? [];

        // Validate shared fields
        $sharedValidator = Validator::make($request->all(), [
            'city_id' => 'nullable|exists:cities,id',
            'sector_id' => 'nullable|exists:sectors,id',
            'house_id' => 'required|exists:houses,id',
        ], [], [
            'house_id' => 'House Number',
        ]);

        if ($sharedValidator->fails()) {
            return redirect()->back()
                ->withErrors($sharedValidator)
                ->withInput();
        }

        $allErrors = new \Illuminate\Support\MessageBag();

        // Validate all complaint entries
        foreach ($complaintsData as $index => $entry) {
            $entryData = $entry;
            if (isset($entryData['complaint_title_id']) && $entryData['complaint_title_id'] === 'other') {
                $entryData['complaint_title_id'] = null;
            }

            $rules = [
                'category' => 'required|exists:complaint_categories,id',
                'complaint_title_id' => 'required_without_all:title_other,title|nullable|exists:complaint_titles,id,deleted_at,NULL',
                'title_other' => 'required_without:complaint_title_id|nullable|string|max:255',
                'title' => 'nullable|string|max:255',
                'priority' => 'required|in:normal,emergency',
                'availability_time' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'assigned_employee_id' => 'nullable|exists:employees,id',
            ];

            $messages = [
                'complaint_title_id.required_without_all' => "Complaint #" . ($index + 1) . " Complaint Type is required.",
                'title_other.required_without' => "Complaint #" . ($index + 1) . " Custom Title is required when 'Other' is selected.",
            ];

            $validator = Validator::make($entryData, $rules, $messages, [
                'category' => "Complaint #" . ($index + 1) . " Category",
                'priority' => "Complaint #" . ($index + 1) . " Priority",
                'assigned_employee_id' => "Complaint #" . ($index + 1) . " Assign Employee",
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $msg) {
                    $allErrors->add("complaint_{$index}", $msg);
                }
            }
        }

        // If there are validation failures in ANY complaint entry, return back with ALL inputs preserved
        if ($allErrors->any()) {
            return redirect()->back()
                ->withErrors($allErrors)
                ->withInput();
        }

        // All entries valid -> Save all in DB transaction
        DB::beginTransaction();

        try {
            $createdIds = [];
            $currentEmployee = Employee::first();
            $creatorName = auth()->user()->name ?? auth()->user()->username ?? 'Staff';

            foreach ($complaintsData as $entry) {
                $rawTitleId = $entry['complaint_title_id'] ?? null;
                $complaintTitleId = (is_numeric($rawTitleId) && (int) $rawTitleId > 0) ? (int) $rawTitleId : null;

                $customTitle = null;
                if (!$complaintTitleId) {
                    $rawTitleOther = $entry['title_other'] ?? $entry['title'] ?? null;
                    if (is_array($rawTitleOther)) {
                        $rawTitleOther = end($rawTitleOther);
                    }
                    $customTitle = is_string($rawTitleOther) ? trim($rawTitleOther) : null;
                    if ($customTitle && strtolower($customTitle) === 'other') {
                        $customTitle = null;
                    }
                }

                $assignedEmpId = $entry['assigned_employee_id'] ?? null ?: null;
                $complaintStatus = $assignedEmpId ? Complaint::STATUS_IN_PROGRESS : Complaint::STATUS_UNASSIGNED;

                $complaint = Complaint::create([
                    'complaint_title_id' => $complaintTitleId,
                    'title' => $customTitle,
                    'house_id' => $request->house_id ?: null,
                    'city_id' => $request->city_id ?: null,
                    'sector_id' => $request->sector_id ?: null,
                    'category_id' => $entry['category'],
                    'sub_category_id' => $entry['sub_category_id'] ?? null,
                    'priority' => $entry['priority'],
                    'availability_time' => $entry['availability_time'] ?? null,
                    'description' => $entry['description'] ?? null,
                    'assigned_employee_id' => $assignedEmpId,
                    'status' => $complaintStatus,
                ]);

                $createdIds[] = $complaint->id;

                if ($currentEmployee) {
                    ComplaintLog::create([
                        'complaint_id' => $complaint->id,
                        'action_by' => $currentEmployee->id,
                        'action' => 'created',
                        'remarks' => 'Complaint created by ' . $creatorName,
                    ]);
                }
            }

            DB::commit();

            $count = count($createdIds);
            $message = $count > 1
                ? "{$count} Complaints created successfully."
                : 'Complaint created successfully.';

            return redirect()->route('admin.complaints.index')
                ->with('success', $message)
                ->with('print_complaint_ids', $createdIds);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create complaints: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified complaint
     */
    public function show(Complaint $complaint)
    {
        $complaint->load(['assignedEmployee', 'city', 'sector', 'unit.office', 'spareParts.spare', 'spareApprovals', 'logs.actionBy', 'category', 'subCategory', 'complaintTitle']);
        return view('admin.complaints.show', compact('complaint'));
    }

    /**
     * Show the form for editing the specified complaint
     */
    public function edit(Complaint $complaint)
    {
        if (in_array($complaint->status, ['resolved', 'closed'])) {
            return redirect()->route('admin.complaints.index')
                ->with('error', 'Resolved or Closed complaints cannot be edited.');
        }
        $complaint->load(['assignedEmployee', 'city', 'sector', 'unit.office']);

        $employeesQuery = Employee::where('status', 1)->with(['designation'])->orderBy('name');

        $this->filterEmployeesByLocation($employeesQuery, Auth::user());
        $employees = $employeesQuery->get();

        $categories = Schema::hasTable('complaint_categories')
            ? ComplaintCategory::where('status', 1)->orderBy('name')->pluck('name', 'id')
            : collect();

        // Get cities and sectors for dropdowns
        $citiesQuery = City::where('status', 1)->orderBy('id', 'asc');
        $userCityIds = $this->getUserCityIds(Auth::user());
        if ($userCityIds !== null) {
            $citiesQuery->whereIn('id', $userCityIds);
        }
        $cities = Schema::hasTable('cities') ? $citiesQuery->get() : collect();

        // Load sectors for the complaint's city (via house if needed)
        $sectors = collect();
        $complaintCityId = $complaint->city_id ?? $complaint->house?->city_id;
        if ($complaintCityId) {
            $sectors = Sector::where('city_id', $complaintCityId)
                ->where('status', 1)
                ->orderBy('name')
                ->get();
        }

        $defaultCityId = $complaint->city_id ?? $complaint->house?->city_id ?? (!empty(Auth::user()->city_ids) ? Auth::user()->city_ids[0] : null);
        $defaultSectorId = $complaint->sector_id ?? $complaint->house?->sector_id ?? (!empty(Auth::user()->sector_ids) ? Auth::user()->sector_ids[0] : null);

        // Only load the assigned house for edit form initial option (rest loaded via AJAX Select2)
        $houses = $complaint->house ? collect([$complaint->house]) : collect();

        return view('admin.complaints.edit', compact('complaint', 'employees', 'categories', 'cities', 'sectors', 'defaultCityId', 'defaultSectorId', 'houses'));
    }

    /**
     * Update the specified complaint
     */
    public function update(Request $request, Complaint $complaint)
    {
        if (in_array($complaint->status, ['resolved', 'closed'])) {
            return redirect()->route('admin.complaints.index')
                ->with('error', 'Resolved or Closed complaints cannot be updated.');
        }
        $data = $request->all();
        if (isset($data['complaint_title_id']) && $data['complaint_title_id'] === 'other') {
            $data['complaint_title_id'] = null;
        }

        $validator = Validator::make($data, [
            'category' => 'required|exists:complaint_categories,id',
            'complaint_title_id' => 'required_without_all:title_other,title|nullable|exists:complaint_titles,id',
            'title_other' => 'required_without:complaint_title_id|nullable|string|max:255',
            'title' => 'nullable|string|max:255',
            'priority' => 'required|in:normal,emergency',
            'availability_time' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'assigned_employee_id' => 'nullable|exists:employees,id',
            'spare_parts' => 'nullable|array',
            'spare_parts.0.spare_id' => 'nullable|exists:spares,id',
            'spare_parts.0.quantity' => 'nullable|integer|min:1',
            'city_id' => 'nullable|exists:cities,id',
            'sector_id' => 'nullable|exists:sectors,id',
            'house_id' => 'required|exists:houses,id',
        ], [
            'complaint_title_id.required_without_all' => 'Complaint Type is required.',
            'title_other.required_without' => 'Custom Complaint Type is required when "Other" is selected.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $oldStatus = $complaint->status;
        $oldAssignedTo = $complaint->assigned_employee_id;

        // Title Updating Logic
        $rawTitleId = $request->complaint_title_id;
        $complaintTitleId = (is_numeric($rawTitleId) && (int) $rawTitleId > 0) ? (int) $rawTitleId : null;
        $customTitle = null;

        if (!$complaintTitleId) {
            $rawTitleOther = $request->title_other ?? $request->title ?? null;
            if (is_array($rawTitleOther)) {
                $rawTitleOther = end($rawTitleOther);
            }
            $customTitle = is_string($rawTitleOther) ? trim($rawTitleOther) : null;
            if ($customTitle && strtolower($customTitle) === 'other') {
                $customTitle = null;
            }
        }

        $newStatus = $complaint->status;

        // If an employee is assigned, automatically update status to IN_PROGRESS if it was unassigned/new
        if ($request->filled('assigned_employee_id')) {
            $unassignedStatuses = [Complaint::STATUS_UNASSIGNED, '2', 2, 'unassigned', 'new'];
            if (in_array($newStatus, $unassignedStatuses) || $request->status === 'assigned' || $request->status == Complaint::STATUS_ASSIGNED || $request->status === 'in_progress' || $request->status == Complaint::STATUS_IN_PROGRESS) {
                $newStatus = Complaint::STATUS_IN_PROGRESS;
            }
        } elseif ($request->has('assigned_employee_id') && empty($request->assigned_employee_id)) {
            $assignedStatuses = [Complaint::STATUS_ASSIGNED, Complaint::STATUS_IN_PROGRESS, '3', 3, '0', 0, 'assigned', 'in_progress'];
            if (in_array($newStatus, $assignedStatuses) || $request->status === 'unassigned' || $request->status == Complaint::STATUS_UNASSIGNED) {
                $newStatus = Complaint::STATUS_UNASSIGNED;
            }
        }

        $complaint->update([
            'complaint_title_id' => $complaintTitleId,
            'title' => $customTitle,
            'house_id' => $request->house_id ?: null,
            'unit_id' => House::find($request->house_id)?->current_unit_id,
            'city_id' => $request->city_id ?: null,
            'sector_id' => $request->sector_id ?: null,
            'category_id' => $request->category,
            'sub_category_id' => $request->sub_category_id ?: null,
            'priority' => $request->priority,
            'availability_time' => $request->availability_time,
            'description' => $request->description,
            'assigned_employee_id' => $request->assigned_employee_id ?: null,
            'status' => $newStatus,
        ]);


        // Update product (spare) selection only if provided
        if ($request->filled('spare_parts') && isset($request->spare_parts[0]['spare_id']) && $request->spare_parts[0]['spare_id']) {
            try {
                DB::beginTransaction();

                $currentEmployee = Employee::first();

                // Remove existing complaint spares without stock adjustment
                $complaint->spareParts()->delete();

                // Add the new selection (single box form)
                $part = $request->spare_parts[0];
                $spare = Spare::find($part['spare_id']);
                if (!$spare) {
                    throw new \Exception('Selected product not found.');
                }

                ComplaintSpare::create([
                    'complaint_id' => $complaint->id,
                    'spare_id' => $spare->id,
                    'quantity' => (int) ($part['quantity'] ?? 1),
                    'used_by' => $currentEmployee?->id ?? Employee::first()->id,
                    'used_at' => now(),
                ]);

                // Also update the main complaints table for compatibility
                $complaint->update([
                    'spare_id' => $spare->id,
                    'spare_quantity' => (int) ($part['quantity'] ?? 1),
                    'spare_used_by' => $currentEmployee?->id ?? Employee::first()->id,
                    'spare_used_at' => now(),
                ]);

                if ($currentEmployee) {
                    ComplaintLog::create([
                        'complaint_id' => $complaint->id,
                        'action_by' => $currentEmployee->id,
                        'action' => 'spare_parts_updated',
                        'remarks' => "Updated product to {$spare->item_name} (Qty: " . ((int) ($part['quantity'] ?? 1)) . ")",
                    ]);
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Failed to update product/quantity: ' . $e->getMessage())->withInput();
            }
        }

        // Log status changes only when the stored status actually changed.
        // Reading it back from the model (instead of the raw request) avoids
        // the empty "Status changed from x to  by Admin" rows that appeared
        // when the edit form did not submit a status field.
        $newStatusKey = $complaint->status;
        $newAssignedTo = $complaint->assigned_employee_id;
        $assignmentChanged = (string) $oldAssignedTo !== (string) $newAssignedTo;
        $statusChanged = (string) $oldStatus !== (string) $newStatusKey;

        // Assigning a technician also moves an unassigned complaint to
        // in_progress. That is one event, so write one assignment entry
        // instead of a status entry plus an assignment entry.
        $statusOnlyFromAssignment = $statusChanged
            && $assignmentChanged
            && $newAssignedTo
            && in_array((string) $oldStatus, ['unassigned', 'new', 'assigned', '2', '3'], true)
            && (string) $newStatusKey === 'in_progress';

        $statusNotified = false;
        if ($statusChanged && ! $statusOnlyFromAssignment) {
            $statusDisplay = $newStatusKey === 'resolved' ? 'addressed' : $newStatusKey;
            $oldStatusDisplay = $oldStatus === 'resolved' ? 'addressed' : $oldStatus;
            $currentEmployee = Employee::first();
            if ($currentEmployee) {
                $updaterName = auth()->user()->name ?? auth()->user()->username ?? 'Staff';
                ComplaintLog::create([
                    'complaint_id' => $complaint->id,
                    'action_by' => $currentEmployee->id,
                    'action' => 'status_changed',
                    'remarks' => "Status changed from {$oldStatusDisplay} to {$statusDisplay} by {$updaterName}",
                ]);
            }

            // Send Notification to the House (User) for status change
            if ($complaint->house) {
                try {
                    $changeRemarks = $request->input('remarks') ?: $request->input('notes');
                    $complaint->house->notify(new \App\Notifications\ComplaintStatusUpdated($complaint, $newStatusKey, $changeRemarks));
                    $statusNotified = true;
                } catch (\Exception $e) {
                    Log::error('Notification Failed in update(): ' . $e->getMessage());
                }
            }
        }

        // Log assignment changes once per real change. Repeated saves for the
        // same technician are ignored even outside the old 15 second window.
        if ($assignmentChanged) {
            $assignedEmployee = $newAssignedTo ? Employee::find($newAssignedTo) : null;
            $assignmentNote = $assignedEmployee
                ? "Assigned to {$assignedEmployee->name}"
                : "Unassigned";

            $currentEmployee = Employee::first();
            $lastAssignmentLog = $complaint->logs()
                ->whereIn('action', ['assigned', 'assignment_changed'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();
            $alreadyLogged = $lastAssignmentLog
                && trim((string) $lastAssignmentLog->remarks) === trim($assignmentNote);

            if ($currentEmployee && ! $alreadyLogged) {
                ComplaintLog::create([
                    'complaint_id' => $complaint->id,
                    'action_by' => $currentEmployee->id,
                    'action' => $oldAssignedTo ? 'assignment_changed' : 'assigned',
                    'remarks' => $assignmentNote,
                ]);
            }

            // Send Notification to the House (User) for assignment
            if ($complaint->house && ! $statusNotified) {
                try {
                    $assignmentStatus = $newAssignedTo ? 'in_progress' : 'unassigned';
                    $assignmentEvent = $newAssignedTo ? 'assigned' : 'status';
                    $complaint->house->notify(new \App\Notifications\ComplaintStatusUpdated(
                        $complaint,
                        $assignmentStatus,
                        $assignmentNote,
                        $assignmentEvent
                    ));
                } catch (\Exception $e) {
                    Log::error('Notification Failed in update() assignment: ' . $e->getMessage());
                }
            }
        }

        if ($request->filled('redirect_to')) {
            $redirectTo = $request->redirect_to;
            
            // If full URL was passed, convert to relative path if host matches current host
            if (is_string($redirectTo) && (str_starts_with($redirectTo, 'http://') || str_starts_with($redirectTo, 'https://'))) {
                $parsed = parse_url($redirectTo);
                $host = $parsed['host'] ?? null;
                if ($host === $request->getHost()) {
                    $redirectTo = ($parsed['path'] ?? '/') . (isset($parsed['query']) ? '?' . $parsed['query'] : '');
                }
            }

            // Security: Only allow internal redirects to prevent Open Redirect attacks
            // Must be a relative path starting with '/' and not containing backslashes (which browsers can convert to slashes)
            if (is_string($redirectTo) && str_starts_with($redirectTo, '/') && !str_starts_with($redirectTo, '//') && !str_contains($redirectTo, '\\')) {
                return redirect($redirectTo)
                    ->with('success', 'Complaint updated successfully.');
            }
            
            // If redirect_to is not a safe internal path, fall through to default redirect
        }

        return redirect()->route('admin.complaints.index')
            ->with('success', 'Complaint updated successfully.');
    }

    /**
     * Remove the specified complaint
     */
    public function destroy(Complaint $complaint)
    {
        try {
            // Soft delete - no need to check for related records as soft delete preserves them
            // Also no need to manually delete related records as they will be soft deleted too
            $complaint->delete(); // This will now soft delete due to SoftDeletes trait

            return redirect()->route('admin.complaints.index')
                ->with('success', 'Complaint deleted successfully.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting complaint: ' . $e->getMessage());
        }
    }

    /**
     * Assign complaint to employee
     */
    public function assign(Request $request, Complaint $complaint)
    {
        $validator = Validator::make($request->all(), [
            'assigned_employee_id' => 'required|exists:employees,id',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator);
        }

        $employee = Employee::find($request->assigned_employee_id);
        $previousAssignee = $complaint->assigned_employee_id;

        $complaint->update([
            'assigned_employee_id' => $request->assigned_employee_id,
            'status' => Complaint::STATUS_IN_PROGRESS,
        ]);

        $currentEmployee = Employee::first();
        if ($currentEmployee) {
            $assignmentNote = trim("Assigned to {$employee->name}. " . ($request->notes ?? ''));
            $lastAssignmentLog = $complaint->logs()
                ->whereIn('action', ['assigned', 'assignment_changed'])
                ->orderByDesc('id')
                ->first();
            $alreadyLogged = $lastAssignmentLog
                && str_contains((string) $lastAssignmentLog->remarks, "Assigned to {$employee->name}");

            if (! $alreadyLogged) {
                ComplaintLog::create([
                    'complaint_id' => $complaint->id,
                    'action_by' => $currentEmployee->id,
                    'action' => $previousAssignee ? 'assignment_changed' : 'assigned',
                    'remarks' => $assignmentNote,
                ]);
            }
        }

        // Send Notification to the House (User)
        if ($complaint->house) {
            try {
                $complaint->house->notify(new \App\Notifications\ComplaintStatusUpdated($complaint, 'in_progress', $request->notes ?? null, 'assigned'));
            } catch (\Exception $e) {
                Log::error('Notification Failed in assign(): ' . $e->getMessage());
            }
        }

        return redirect()->back()
            ->with('success', 'Complaint assigned successfully.');
    }

    /**
     * Update complaint status
     */
    public function updateStatus(Request $request, Complaint $complaint)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:new,assigned,in_progress,resolved,work_performa,maint_performa,product_na,un_authorized,door_lock',
            'notes' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);


        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first() ?: 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            return redirect()->back()
                ->withErrors($validator);
        }

        $oldStatus = $complaint->status;

        // Prevent status update for unassigned complaints unless assigning an employee
        if (($complaint->status === 'unassigned' || $complaint->status === 'new' || !$complaint->assigned_employee_id) && $request->status !== 'assigned' && $request->status !== 'unassigned') {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'success' => false,
                    'message' => 'Please assign an employee to the complaint first before changing its status.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Please assign an employee to the complaint first before changing its status.');
        }

        // Get remarks - prefer remarks field, fallback to notes
        $remarks = $request->input('remarks') ?: $request->input('notes') ?: '';

        // 'new' is a legacy label for an unassigned complaint. The status
        // column is a TINYINT, so map the requested key before saving.
        $newStatusKey = $request->status === 'new' ? 'unassigned' : $request->status;

        // Keep closed_at in step with the new status. Save through the model so
        // the `updating` hook and the status mutator both run (a raw
        // DB::table() update bypasses them and can write a string into the
        // TINYINT column).
        $complaint->status = $newStatusKey;
        if ($newStatusKey === 'resolved') {
            if (! $complaint->closed_at) {
                // Store the same moment in UTC (Asia/Karachi is UTC+5).
                $complaint->closed_at = \Carbon\Carbon::now('Asia/Karachi')->utc();
            }
        } else {
            // If status is changed from addressed to something else, clear closed_at
            $complaint->closed_at = null;
        }
        $complaint->save();

        // Also sync spare_approval_performa performa_type to match new status if applicable
        $performaTypesList = ['work_performa', 'maint_performa', 'product_na', 'door_lock'];
        $newPerformaType = in_array($request->status, $performaTypesList) ? $request->status : null;
        DB::table('spare_approval_performa')
            ->where('complaint_id', $complaint->id)
            ->update(['performa_type' => $newPerformaType]);

        // Refresh the complaint model to get updated data
        $complaint->refresh();


        $currentEmployee = Employee::first();
        $statusChanged = $oldStatus !== $newStatusKey;
        if ($currentEmployee && $statusChanged) {
            $updaterName = auth()->user()->name ?? auth()->user()->username ?? 'Staff';
            // Initialize log remarks with status change message
            $statusDisplay = $newStatusKey === 'resolved' ? 'addressed' : $newStatusKey;
            $oldStatusDisplay = $oldStatus === 'resolved' ? 'addressed' : $oldStatus;
            $logRemarks = "Status changed from {$oldStatusDisplay} to {$statusDisplay} by {$updaterName}";

            if ($remarks) {
                $logRemarks .= ". Remarks: " . $remarks;
            }
            ComplaintLog::create([
                'complaint_id' => $complaint->id,
                'action_by' => $currentEmployee->id,
                'action' => 'status_changed',
                'remarks' => $logRemarks,
            ]);
        }

        // Send Notification to the House (User)
        // Ensure we load the house relationship
        $house = $complaint->house;
        if ($house && $statusChanged) {
            try {
                $house->notify(new \App\Notifications\ComplaintStatusUpdated($complaint, $newStatusKey, $remarks));
            } catch (\Exception $e) {
                // Log error but don't fail the written request
                \Illuminate\Support\Facades\Log::error('Notification Failed: ' . $e->getMessage());
            }
        }

        // Return JSON for AJAX requests
        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            // Get the updated status directly from database to ensure accuracy
            $updatedStatus = DB::table('complaints')->where('id', $complaint->id)->value('status');
            $updatedClosedAt = DB::table('complaints')->where('id', $complaint->id)->value('closed_at');

            return response()->json([
                'success' => true,
                'message' => 'Complaint status updated successfully.',
                'complaint' => [
                    'id' => $complaint->id,
                    'status' => $updatedStatus,
                    'old_status' => $oldStatus,
                    'closed_at' => $updatedClosedAt ? \Carbon\Carbon::parse($updatedClosedAt)->format('d-m-Y H:i:s') : null,
                ]
            ]);
        }

        return redirect()->back()
            ->with('success', 'Complaint status updated successfully.');
    }

    /**
     * Add notes to complaint
     */
    public function addNotes(Request $request, Complaint $complaint)
    {
        $validator = Validator::make($request->all(), [
            'notes' => 'required|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator);
        }

        $currentEmployee = Employee::first();
        if ($currentEmployee) {
            ComplaintLog::create([
                'complaint_id' => $complaint->id,
                'action_by' => $currentEmployee->id,
                'action' => 'note_added',
                'remarks' => $request->notes,
            ]);
        }

        return redirect()->back()
            ->with('success', 'Notes added successfully.');
    }

    /**
     * Get complaint statistics
     */
    public function getStatistics(Request $request)
    {
        $period = $request->get('period', '30'); // days

        $stats = [
            'total' => Complaint::where('created_at', '>=', now()->subDays($period))->count(),
            'new' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_UNASSIGNED)->count(),
            'assigned' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_ASSIGNED)->count(),
            'in_progress' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_IN_PROGRESS)->count(),
            'addressed' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_RESOLVED)->count(),
            'work_performa' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_WORK_PERFORMA)->count(),
            'maint_performa' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_MAINT_PERFORMA)->count(),
            'product_na' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_PRODUCT_NA)->count(),
            'un_authorized' => Complaint::where('created_at', '>=', now()->subDays($period))->where('status', Complaint::STATUS_UN_AUTHORIZED)->count(),
            'overdue' => Complaint::overdue()->count(),
        ];

        return response()->json($stats);
    }

    /**
     * Get complaint chart data
     */
    public function getChartData(Request $request)
    {
        $period = $request->get('period', '30'); // days

        $data = Complaint::where('created_at', '>=', now()->subDays($period))
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        return response()->json($data);
    }

    /**
     * Get complaints by type
     */
    public function getByType(Request $request)
    {
        $period = $request->get('period', '30'); // days

        $data = Complaint::where('created_at', '>=', now()->subDays($period))
            ->selectRaw('category, COUNT(*) as count')
            ->groupBy('category')
            ->get();

        return response()->json($data);
    }

    /**
     * Get overdue complaints
     */
    public function getOverdue(Request $request)
    {
        $days = $request->get('days', 7);

        $overdue = Complaint::overdue($days)
            ->with(['house', 'assignedEmployee'])
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($overdue);
    }

    /**
     * Get employee performance
     */
    public function getEmployeePerformance(Request $request)
    {
        $period = $request->get('period', '30'); // days

        $performance = Complaint::where('created_at', '>=', now()->subDays($period))
            ->whereNotNull('assigned_employee_id')
            ->selectRaw('assigned_employee_id, COUNT(*) as total_complaints, 
                SUM(CASE WHEN status IN ("resolved", "closed", 1, "1") THEN 1 ELSE 0 END) as addressed_complaints,
                SUM(CASE WHEN status IN ("work_performa", 4, "4") THEN 1 ELSE 0 END) as work_performa_count,
                SUM(CASE WHEN status IN ("maint_performa", 5, "5") THEN 1 ELSE 0 END) as maint_performa_count,
                SUM(CASE WHEN status IN ("product_na", 8, "8") THEN 1 ELSE 0 END) as product_na_count,
                SUM(CASE WHEN status IN ("un_authorized", 9, "9") THEN 1 ELSE 0 END) as un_authorized_count,
                AVG(CASE WHEN status IN ("resolved", "closed", 1, "1") THEN TIMESTAMPDIFF(HOUR, complaints.created_at, complaints.updated_at) ELSE NULL END) as avg_resolution_time')
            ->groupBy('assigned_employee_id')
            ->with('assignedEmployee')
            ->get();

        return response()->json($performance);
    }

    /**
     * Print complaint slip
     */
    public function printSlip(Complaint $complaint)
    {
        $complaint->load(['assignedEmployee.designation', 'attachments', 'house', 'category', 'subCategory', 'city', 'sector', 'logs.actionBy']);

        return view('admin.complaints.print-slip', compact('complaint'));
    }

    /**
     * Bulk actions on complaints
     */
    public function bulkAction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:assign,change_status,change_priority,delete',
            'complaint_ids' => 'required|array|min:1',
            'complaint_ids.*' => 'exists:complaints,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator);
        }

        $complaintIds = $request->complaint_ids;
        $action = $request->action;

        switch ($action) {
            case 'assign':
                $validator = Validator::make($request->all(), [
                    'assigned_employee_id' => 'required|exists:employees,id',
                ]);

                if ($validator->fails()) {
                    return redirect()->back()->withErrors($validator);
                }

                Complaint::whereIn('id', $complaintIds)->update([
                    'assigned_employee_id' => $request->assigned_employee_id,
                    'status' => Complaint::STATUS_IN_PROGRESS,
                ]);
                $message = 'Selected complaints assigned successfully.';
                break;

            case 'change_status':
                $validator = Validator::make($request->all(), [
                    'status' => 'required|in:new,assigned,in_progress,resolved,work_performa,maint_performa,product_na,un_authorized,door_lock',
                ]);

                if ($validator->fails()) {
                    return redirect()->back()->withErrors($validator);
                }

                if ($request->status !== 'assigned' && $request->status !== 'unassigned') {
                    $unassignedCount = Complaint::whereIn('id', $complaintIds)
                        ->where(function($q) {
                            $q->whereNull('assigned_employee_id')
                              ->orWhere('status', Complaint::STATUS_UNASSIGNED);
                        })->count();

                    if ($unassignedCount > 0) {
                        return redirect()->back()->with('error', 'Some selected complaints are unassigned. Please assign an employee first before changing status.');
                    }
                }

                // Set closed_at when status becomes 'addressed', but only if not already set
                if ($request->status === 'resolved') {
                    $nowKarachi = \Carbon\Carbon::now('Asia/Karachi');
                    Complaint::whereIn('id', $complaintIds)
                        ->whereNull('closed_at')
                        ->update([
                            'status' => Complaint::STATUS_RESOLVED,
                            'closed_at' => $nowKarachi->utc(),
                        ]);

                    // Update status for complaints that already have closed_at
                    Complaint::whereIn('id', $complaintIds)
                        ->whereNotNull('closed_at')
                        ->update([
                            'status' => Complaint::STATUS_RESOLVED,
                        ]);
                } else {
                    // If status is changed from addressed to something else, clear closed_at
                    // Convert string status to integer for DB ('new' is a legacy
                    // label for an unassigned complaint).
                    $keyMap = Complaint::getStatusKeyToIdMap();
                    $requestedBulkStatus = $request->status === 'new' ? 'unassigned' : $request->status;
                    $bulkStatusId = $keyMap[$requestedBulkStatus] ?? Complaint::STATUS_UNASSIGNED;
                    Complaint::whereIn('id', $complaintIds)->update([
                        'status' => $bulkStatusId,
                        'closed_at' => null,
                    ]);
                }

                $performaTypesList = ['work_performa', 'maint_performa', 'product_na', 'door_lock'];
                $newPerformaType = in_array($request->status, $performaTypesList) ? $request->status : null;
                DB::table('spare_approval_performa')
                    ->whereIn('complaint_id', $complaintIds)
                    ->update(['performa_type' => $newPerformaType]);

                $message = 'Selected complaints status updated successfully.';
                break;

            case 'change_priority':
                $validator = Validator::make($request->all(), [
                    'priority' => 'required|in:normal,emergency',
                ]);

                if ($validator->fails()) {
                    return redirect()->back()->withErrors($validator);
                }

                Complaint::whereIn('id', $complaintIds)->update(['priority' => $request->priority]);
                $message = 'Selected complaints priority updated successfully.';
                break;

            case 'delete':
                // Check for related records
                $complaintsWithRecords = Complaint::whereIn('id', $complaintIds)
                    ->where(function ($q) {
                        $q->whereHas('spareParts')
                            ->orWhereHas('spareApprovals');
                    })
                    ->count();

                if ($complaintsWithRecords > 0) {
                    return redirect()->back()
                        ->with('error', 'Some complaints cannot be deleted due to existing related records.');
                }

                Complaint::whereIn('id', $complaintIds)->delete();
                $message = 'Selected complaints deleted successfully.';
                break;
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Add spare parts to complaint with automatic stock deduction
     */
    public function addSpareParts(Request $request, Complaint $complaint)
    {
        $validator = Validator::make($request->all(), [
            'spare_parts' => 'required|array|min:1',
            'spare_parts.*.spare_id' => 'required|exists:spares,id',
            'spare_parts.*.quantity' => 'required|integer|min:1',
            'remarks' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $currentEmployee = Employee::first();
            if (!$currentEmployee) {
                throw new \Exception('Employee record not found');
            }

            $totalCost = 0;
            $usedParts = [];

            foreach ($request->spare_parts as $part) {
                $spare = Spare::find($part['spare_id']);

                if (!$spare) {
                    throw new \Exception("Spare part not found: {$part['spare_id']}");
                }

                // Create complaint spare record
                $complaintSpare = ComplaintSpare::create([
                    'complaint_id' => $complaint->id,
                    'spare_id' => $spare->id,
                    'quantity' => $part['quantity'],
                    'used_by' => $currentEmployee->id,
                    'used_at' => now(),
                ]);

                // Also update the main complaints table if it's the first spare part
                if (!$complaint->spare_id) {
                    $complaint->update([
                        'spare_id' => $spare->id,
                        'spare_quantity' => $part['quantity'],
                        'spare_used_by' => $currentEmployee->id,
                        'spare_used_at' => now(),
                    ]);
                }

                // No stock deduction here; happens on approval

                $totalCost += $spare->unit_price * $part['quantity'];
                $usedParts[] = "{$spare->item_name} (Qty: {$part['quantity']})";
            }

            // Log the spare parts usage
            ComplaintLog::create([
                'complaint_id' => $complaint->id,
                'action_by' => $currentEmployee->id,
                'action' => 'spare_parts_added',
                'remarks' => 'Added spare parts: ' . implode(', ', $usedParts) . '. Total cost: PKR ' . number_format($totalCost, 2) . ($request->remarks ? '. Remarks: ' . $request->remarks : ''),
            ]);

            DB::commit();

            return redirect()->back()
                ->with('success', 'Spare parts added successfully. Total cost: PKR ' . number_format($totalCost, 2));

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to add spare parts: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Export complaints to a real paginated .pdf or .xlsx file.
     * Large exports are handled by the detached CLI worker.
     */
    public function export(Request $request, ComplaintExportService $exporter, ExportJobStore $store)
    {
        $user = Auth::user();

        $filters = $request->query();
        unset($filters['export_all'], $filters['export_format'], $filters['format'], $filters['title']);

        $format = strtolower((string) $request->input('export_format', $request->input('format', 'xlsx')));
        $total = $exporter->count($filters, $user);

        if ($total === 0) {
            if ($format === 'pdf' || $request->expectsJson()) {
                return response()->json([
                    'message' => 'No complaints found for the selected filters.',
                    'total' => 0,
                ], 404);
            }

            return redirect()->back()->with('error', 'No complaints found for the selected filters.');
        }

        $syncLimit = XlsxExporter::synchronousRowLimit();

        if ($format === 'pdf') {
            $limit = XlsxExporter::pdfRowLimit();

            if ($total > $limit) {
                return response()->json([
                    'message' => "This selection contains {$total} complaints. PDF export supports up to {$limit} rows. Please use Export to Excel for the full dataset, or narrow the filters for PDF.",
                    'total' => $total,
                    'limit' => $limit,
                ], 422);
            }

            $title = mb_substr(trim((string) $request->input('title', 'Complaints Report')) ?: 'Complaints Report', 0, 100);

            if ($total > $syncLimit) {
                $token = $store->create($filters, (int) $user->id, $total, 'pdf');
                $store->update($token, ['title' => $title]);
                $this->spawnExportWorker($token);

                return response()->json([
                    'status' => 'queued',
                    'token' => $token,
                    'total' => $total,
                    'message' => "Preparing a PDF with {$total} complaints in the background.",
                ], 202);
            }

            $path = storage_path('app/exports/sync-' . Str::random(24) . '.pdf');
            $exporter->writePdfToFile($filters, $user, $path, $title, $limit);

            return response()
                ->download($path, 'complaints_export_' . now()->format('Y-m-d_H-i-s') . '.pdf', [
                    'Content-Type' => 'application/pdf',
                ])
                ->deleteFileAfterSend(true);
        }

        if (!in_array($format, ['xlsx', 'excel', 'csv'], true)) {
            return response()->json(['message' => 'Unsupported export format.'], 422);
        }

        // A very large export would exceed the web server / PHP-FPM request
        // timeout, so hand it to the detached CLI worker and let the browser
        // poll for completion.
        if ($total > $syncLimit) {
            $token = $store->create($filters, (int) $user->id, $total, 'xlsx');
            $this->spawnExportWorker($token);

            return response()->json([
                'status' => 'queued',
                'token' => $token,
                'total' => $total,
                'message' => "This selection contains {$total} complaints, so the Excel file is being prepared in the background.",
            ], 202);
        }

        $path = storage_path('app/exports/sync-' . Str::random(24) . '.xlsx');
        $exporter->writeXlsxToFile($filters, $user, $path);

        return response()
            ->download($path, 'complaints_export_' . now()->format('Y-m-d_H-i-s') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    /**
     * Poll a queued complaint export.
     */
    public function exportStatus(string $token, ExportJobStore $store)
    {
        $job = $store->get($token);

        if (!$job || (int) ($job['user_id'] ?? 0) !== (int) Auth::id()) {
            return response()->json(['status' => 'missing', 'message' => 'Export job not found.'], 404);
        }

        $payload = [
            'status' => $job['status'] ?? 'queued',
            'total' => $job['total'] ?? null,
            'rows' => $job['rows'] ?? null,
            'processed_rows' => $job['processed_rows'] ?? null,
            'format' => $job['format'] ?? 'xlsx',
            'message' => $job['message'] ?? null,
        ];

        if (($job['status'] ?? null) === 'completed') {
            $payload['download_url'] = route('admin.complaints.export.download', ['token' => $token]);
        }

        return response()->json($payload);
    }

    /**
     * Download a completed queued complaint export.
     */
    public function exportDownload(string $token, ExportJobStore $store)
    {
        $job = $store->get($token);

        if (!$job || (int) ($job['user_id'] ?? 0) !== (int) Auth::id()) {
            abort(404);
        }

        if (($job['status'] ?? null) !== 'completed') {
            abort(404);
        }

        $path = $store->outputPath($token);

        if (!is_file($path)) {
            abort(404);
        }

        return response()->download($path, $job['file'] ?? $store->outputFilename($token));
    }

    private function spawnExportWorker(string $token): void
    {
        // Development / Windows: run inline. Production Linux: detach so the
        // request can return immediately.
        if (PHP_OS_FAMILY === 'Windows') {
            \Illuminate\Support\Facades\Artisan::call('exports:complaints', ['token' => $token]);

            return;
        }

        $php = config('exports.complaints.php_cli_binary', '/usr/bin/php');

        $command = sprintf(
            'nohup nice -n 5 %s %s exports:complaints %s </dev/null >> %s 2>&1 &',
            escapeshellarg($php),
            escapeshellarg(base_path('artisan')),
            escapeshellarg($token),
            escapeshellarg(storage_path('logs/complaint-exports.log'))
        );

        @exec($command);
    }
}
