<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\City;
use App\Models\Sector;
use App\Models\ComplaintLog;
use App\Models\Category; // Assuming you have this or hardcoded
use App\Models\ComplaintTitle; // Assuming you have this
use App\Models\ComplaintFeedback;
use App\Services\ImageStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ComplaintApiController extends Controller
{
    /**
     * Maximum number of complaints returned to the resident app.
     *
     * Some physical units carry tens of thousands of historical complaints.
     * Loading the full unit history with its relations exhausted PHP's memory
     * limit and returned 500, so the app list is bounded to recent items.
     * Dashboard counters do not use this list; they come from
     * GET /house/summary which aggregates in SQL.
     */
    private const APP_COMPLAINT_LIST_LIMIT = 200;

    /**
     * Helper to get authenticated house from token or request
     * CRITICAL FIX: Never use $request->user() as it triggers session middleware
     */
    private function getAuthenticatedHouse(Request $request)
    {
        // CRITICAL: Always use manual token lookup to avoid session middleware
        $token = $request->bearerToken();
        if (!$token) {
            return null;
        }
        
        $personalAccessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
        if (!$personalAccessToken || $personalAccessToken->tokenable_type !== \App\Models\House::class) {
            return null;
        }
        
        // Load House directly with only required columns to prevent memory leak
        return \App\Models\House::select('id', 'username', 'house_no', 'name', 'phone', 'city_id', 'sector_id', 'current_unit_id', 'address', 'status', 'password_updated_at')
            ->find($personalAccessToken->tokenable_id);
    }

    /**
     * Scope complaints to the allocated physical house/unit.
     *
     * A resident login row can be recreated when a house is reallocated, so
     * history must follow the HouseUnit instead of only the current login row.
     */
    private function applyHouseHistoryScope($query, $house): void
    {
        $unitId = $house->current_unit_id;

        $query->where(function ($q) use ($house, $unitId) {
            // Complaints created by this resident login row.
            $q->where('house_id', $house->id);

            // Complaints for the same physical house/unit, including previous residents.
            if ($unitId) {
                $q->orWhere('unit_id', $unitId);
            }

            // Legacy complaints without unit_id: match by house identity.
            $q->orWhere(function ($legacy) use ($house) {
                $legacy->whereNull('unit_id')
                    ->whereHas('house', function ($h) use ($house) {
                        $h->where('house_no', $house->house_no)
                          ->where('city_id', $house->city_id)
                          ->where('sector_id', $house->sector_id);
                    });
            });
        });
    }

    /**
     * Get all complaints for the logged-in house
     */
    public function index(Request $request)
    {
        // Get house from manual.auth middleware
        $house = $request->input('authenticated_house') ?: $request->user();
        
        if (!$house) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Please login again.'
            ], 401);
        }
        
        $query = Complaint::query();
        $this->applyHouseHistoryScope($query, $house);

        $complaints = $query
            ->with(['assignedEmployee:id,name', 'category', 'complaintTitle']) // Load relations
            ->orderBy('created_at', 'desc')
            ->limit(self::APP_COMPLAINT_LIST_LIMIT)
            ->get()
            ->map(function ($complaint) use ($house) {
                return [
                    'id' => $complaint->id,
                    'cmp' => $complaint->ticket_number, // Fixed: provide ticket_number for cmp field
                    'ticket_number' => $complaint->ticket_number,
                    'can_cancel' => $this->canCancel($complaint, $house),
                    'category' => $complaint->category ? $complaint->category->name : 'Unknown',
                    'category_id' => $complaint->category_id,
                    'title' => $complaint->title ?? ($complaint->complaintTitle ? $complaint->complaintTitle->title : 'Other'),
                    'title_id' => $complaint->complaint_title_id,
                    'designation' => $complaint->designation, // Verify attribute
                    'description' => $complaint->description,
                    'availability_time' => $complaint->availability_time,
                    'status' => $complaint->mapped_status,
                    'status_id' => $complaint->status_id,
                    'status_label' => $complaint->status_display,
                    'priority' => strtolower($complaint->priority ?? 'normal') === 'emergency' ? 'emergency' : 'normal',
                    'priority_label' => $complaint->priority_display,
                    'created_at' => $complaint->created_at->timezone('Asia/Karachi')->format('M d, Y H:i'),
                    'closed_at' => $complaint->closed_at ? $complaint->closed_at->timezone('Asia/Karachi')->format('M d, Y H:i') : null,
                    'assigned_employee' => $complaint->assignedEmployee ? $complaint->assignedEmployee->name : null,
                ];
            });

        return response()->json([
            'success' => true,
            'complaints' => $complaints
        ]);
    }

    /**
     * Get single complaint details
     */
    public function show(Request $request, $id)
    {
        $house = $request->input('authenticated_house') ?: $request->user();
        if (!$house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Please login again.'], 401);
        }

        $query = Complaint::where('id', $id);
        $this->applyHouseHistoryScope($query, $house);

        $complaint = $query
            ->with([
                'category',
                'complaintTitle',
                'attachments',
                'assignedEmployee',
                'city:id,name,cme_id',
                'sector:id,name',
                'house:id,house_no,office_id',
                'house.office:id,office_name,cme_id',
                'unit:id,house_no,office_id',
                'unit.office:id,office_name,cme_id',
            ])
            ->first();

        if (!$complaint) {
            return response()->json(['success' => false, 'message' => 'Complaint not found'], 404);
        }

        // Filing location exactly as the CMS complaint page shows it.
        $office = $complaint->unit?->office ?: $complaint->house?->office;
        $cmeId = $complaint->city?->cme_id ?: $office?->cme_id;
        $cmeName = $cmeId
            ? DB::table('cmes')->where('id', $cmeId)->value('name')
            : null;

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $complaint->id,
                'ticket_number' => $complaint->ticket_number,
                'title' => $complaint->title ?? ($complaint->complaintTitle ? $complaint->complaintTitle->title : 'Unknown'),
                'category' => $complaint->category ? $complaint->category->name : 'Unknown',
                'category_display' => $complaint->getCategoryDisplayAttribute(),
                'sub_category' => $complaint->complaintTitle?->title,
                'house_no' => $complaint->unit?->house_no ?: $complaint->house?->house_no,
                'office_name' => $office?->office_name,
                'ge_name' => $complaint->city?->name,
                'sector_name' => $complaint->sector?->name,
                'cme_name' => $cmeName,
                'status' => $complaint->mapped_status,
                'status_id' => $complaint->status_id,
                'status_label' => $complaint->status_display,
                'can_cancel' => $this->canCancel($complaint, $house),
                'priority' => strtolower($complaint->priority ?? 'normal') === 'emergency' ? 'emergency' : 'normal',
                'priority_label' => $complaint->priority_display,
                'description' => $complaint->description,
                'created_at' => $complaint->created_at->timezone('Asia/Karachi')->format('d M Y, h:i A'),
                'closed_at' => $complaint->closed_at ? $complaint->closed_at->timezone('Asia/Karachi')->format('d M Y, h:i A') : null,
                'availability_time' => $complaint->availability_time,
                'remarks' => $complaint->remarks, // feedback from admin if any
                'reporter_address' => $complaint->reporter_address ?: ($complaint->house ? $complaint->house->address : null),
                'city' => $complaint->city ? $complaint->city->name : null,
                'sector' => $complaint->sector ? $complaint->sector->name : null,
                'assigned_employee' => $complaint->assignedEmployee ? [
                    'id' => $complaint->assignedEmployee->id,
                    'name' => $complaint->assignedEmployee->name,
                    'designation' => optional($complaint->assignedEmployee->designation)->name,
                    'phone' => $complaint->assignedEmployee->phone,
                ] : null,
                'attachments' => $this->serializeAttachments($complaint),
                'feedback' => $this->serializeFeedback($complaint),
                'feedback_window_open' => $this->feedbackWindowOpen($complaint),
                'can_submit_feedback' => $this->canSubmitResidentFeedback($complaint),
                'logs' => $complaint->logs()->with('actionBy:id,name,designation_id')->orderBy('created_at', 'desc')->get()->map(function($log) {
                    return [
                        'status' => $log->action,
                        'remarks' => $log->remarks,
                        'by' => $log->actionBy ? $log->actionBy->name : null,
                        'created_at' => $log->created_at->timezone('Asia/Karachi')->format('d M Y, h:i A')
                    ];
                })
            ]
        ]);
    }

    /**
     * Register a new complaint
     */
    public function register(Request $request)
    {
        // Get house from custom middleware (manual.auth)
        $house = $request->input('authenticated_house');
        
        // Check if house exists
        if (!$house) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. No valid session found.'
            ], 401);
        }

        // Validate: Accept ID OR Name for compatibility
        $validator = Validator::make($request->all(), [
            'category' => 'required', // Relaxed to check manually
            'title' => 'required',
            'description' => 'required|string',
            'availability_time' => 'nullable|string',
            'priority' => 'nullable|string',
            'address' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Resolve Category (ID or Name)
        $categoryInput = $request->category;
        $categoryId = null;
        if (is_numeric($categoryInput)) {
            $catObj = DB::table('complaint_categories')->where('id', $categoryInput)->where('status', 1)->first();
            $categoryId = $catObj ? $catObj->id : null;
        } else {
            $catObj = DB::table('complaint_categories')
                ->where('status', 1)
                ->where(function ($q) use ($categoryInput) {
                    $q->where('name', $categoryInput)
                      ->orWhere('app_name', $categoryInput);
                })
                ->first();
            $categoryId = $catObj ? $catObj->id : null;
        }

        if (!$categoryId) {
             return response()->json([
                'success' => false,
                'message' => 'Invalid Category',
            ], 422);
        }

        // Resolve Title (ID or Name)
        $titleInput = $request->title;
        $titleId = null;
        $customTitle = null;

        if (is_numeric($titleInput)) {
            $titleId = $titleInput;
        } else {
            // Try matching Name within the Category
            $titleObj = DB::table('complaint_titles')
                ->where('title', $titleInput)
                ->where('category_id', $categoryId)
                ->whereNull('deleted_at')
                ->first();
            
            if ($titleObj) {
                $titleId = $titleObj->id;
            } else {
                // Treated as Custom Title if not found? Or Error?
                // Assuming "Other" or custom text.
                $customTitle = (string) $titleInput;
            }
        }

        // Resolve Priority strictly to 'normal' or 'emergency'
        $priorityVal = strtolower((string)$request->priority);
        $resolvedPriority = (in_array($priorityVal, ['emergency', 'high', 'urgent', '2'], true)) ? 'emergency' : 'normal';

        DB::beginTransaction();
        try {

            // Create complaint WITH model events so SpareApprovalPerforma is created automatically
            $complaint = Complaint::create([
                'complaint_title_id' => $titleId,
                'title'              => $customTitle,
                'house_id'           => $house->id,
                'unit_id'            => $house->current_unit_id,
                'city_id'            => $house->city_id,
                'sector_id'          => $house->sector_id,
                'category_id'        => $categoryId,
                'priority'           => $resolvedPriority,
                'description'        => $request->description,
                'availability_time'  => $request->availability_time,
                'reporter_address'   => $request->filled('address') ? $request->address : $house->address,
                'status'             => 'unassigned',
                'created_via'        => 'app',
            ]);

            ComplaintLog::create([
                'complaint_id' => $complaint->id,
                'action'       => 'created',
                'remarks'      => 'Complaint registered via App by ' . ($house->house_no ?? $house->name ?? 'User'),
            ]);

            $storedAttachments = $this->storeAttachments($request, $complaint->id);

            DB::commit();

            // Return only scalar values to keep the JSON payload small
            return response()->json([
                'success'          => true,
                'message'          => 'Complaint registered successfully',
                'ticket_number'    => $complaint->ticket_number,
                'complaint_id'     => $complaint->id,
                'availability_time'=> $complaint->availability_time,
                'attachments'      => $storedAttachments,
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('API Complaint Registration Error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to register complaint.',
            ], 500);
        }
    }

    /**
     * Get Complaint Categories
     */
    public function categories()
{
    $rows = DB::table('complaint_categories as c')
        ->leftJoin('complaint_titles as t', function($join) {
            $join->on('t.category_id', '=', 'c.id')
                 ->whereNull('t.deleted_at');
        })
        ->where('c.status', 1)
        ->select(
            'c.id as cat_id',
            'c.name as cat_name',
            'c.app_name as cat_app_name',
            'c.description as cat_description',
            't.id as subcat_id',
            't.title as subcat_title'
        )
        ->orderBy('c.name')
        ->orderBy('t.title')
        ->get();

    $data = $rows->groupBy('cat_id')->map(function ($items) {
        $firstItem = $items->first();
        // The app shows the same category names as the CMS admin
        // (B&R / E&M / F&S). `app_name` stays available for reference only.
        $displayName = $firstItem->cat_name ?: ($firstItem->cat_app_name ?: 'Category');

        return [
            "cat_title" => $displayName,
            "cat_name" => $firstItem->cat_name,
            "app_name" => $firstItem->cat_app_name,
            "description" => $firstItem->cat_description,
            "subcats" => $items->whereNotNull('subcat_id')->map(function ($row) {
                return [
                    "subcat_id" => $row->subcat_id,
                    "subcat_title" => $row->subcat_title
                ];
            })->values()->toArray()
        ];
    })->toArray(); // ✅ important: values() NOT used so cat_id stays as key

    return response()->json([
        "success" => true,
        "data" => $data
    ]);
}
    /**
     * Get Complaint Titles (Types)
     */
    public function titles(Request $request)
    {
        $query = DB::table('complaint_titles')
            ->join('complaint_categories', 'complaint_titles.category_id', '=', 'complaint_categories.id')
            ->where('complaint_categories.status', 1)
            ->whereNull('complaint_titles.deleted_at');
        
        if ($request->has('category')) {
            $categoryInput = $request->category;
            if (is_numeric($categoryInput)) {
                $query->where('complaint_titles.category_id', $categoryInput);
            } else {
                $query->where('complaint_categories.name', $categoryInput);
            }
        }

        $titles = $query->orderBy('complaint_titles.title')
            ->get([
                'complaint_titles.id', 
                'complaint_titles.title', 
                'complaint_categories.name as category',
                'complaint_categories.id as category_id'
            ]);

        return response()->json([
            'success' => true,
            'data' => $titles
        ]);
    }

    /**
     * Get Titles for a specific category (RESTful)
     */
    public function getTitlesByCategory($category)
    {
        // Check if category is ID or Name
        $query = DB::table('complaint_titles')
            ->join('complaint_categories', 'complaint_titles.category_id', '=', 'complaint_categories.id')
            ->where('complaint_categories.status', 1)
            ->whereNull('complaint_titles.deleted_at');

        if (is_numeric($category)) {
             $query->where('complaint_titles.category_id', $category);
        } else {
             $categoryName = urldecode($category);
             $query->where('complaint_categories.name', $categoryName);
        }

        $titles = $query->orderBy('complaint_titles.title')
            ->get([
                'complaint_titles.id', 
                'complaint_titles.title', 
                'complaint_categories.name as category',
                'complaint_categories.id as category_id'
            ]);

        return response()->json([
            'success' => true,
            'data' => $titles
        ]);
    }

    /**
     * Get Complaint Priorities (Only 2: Normal & Emergency)
     */
    public function priorities()
    {
        return response()->json([
            'success' => true,
            'data' => [
                ['id' => 'normal', 'name' => 'Normal', 'label' => 'Normal'],
                ['id' => 'emergency', 'name' => 'Emergency', 'label' => 'Emergency'],
            ]
        ]);
    }

    /**
     * Submit resident feedback.
     *
     * Rules:
     *  - Feedback is accepted only while the complaint is resolved/closed and
     *    within 24 hours of it being addressed.
     *  - A resident can submit feedback once per complaint.
     *  - Resident feedback in that window replaces any feedback the office
     *    entered; otherwise the office feedback remains final.
     */
    public function feedback(Request $request, $id = null)
    {
        // Use ID from URL if available, otherwise from request body
        $complaintId = $id ?? $request->complaint_id;

        $validator = Validator::make(array_merge($request->all(), ['complaint_id' => $complaintId]), [
            'complaint_id' => 'required|exists:complaints,id',
            'overall_rating' => 'required|in:excellent,good,satisfied,fair,poor',
            'comments' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $house = $this->getAuthenticatedHouse($request);
        if (!$house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $complaint = Complaint::where('id', $complaintId)
            ->where('house_id', $house->id)
            ->first();

        if (!$complaint) {
            return response()->json(['success' => false, 'message' => 'Complaint not found or unauthorized'], 403);
        }

        if (!in_array($complaint->status, ['resolved', 'closed'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Feedback can only be submitted for a complaint that has been addressed.',
            ], 422);
        }

        // The 24 hour window starts when the complaint was addressed.
        if (!$this->feedbackWindowOpen($complaint)) {
            return response()->json([
                'success' => false,
                'message' => 'Feedback can only be submitted within 24 hours of the complaint being addressed.',
            ], 422);
        }

        if ($this->residentFeedbackExists($complaint->id)) {
            return response()->json([
                'success' => false,
                'message' => 'You have already submitted feedback for this complaint.',
            ], 409);
        }

        DB::beginTransaction();
        try {
            // Resident feedback replaces any office-entered feedback in this window.
            foreach ($this->officeFeedbackQuery($complaint->id) as $officeFeedback) {
                $officeFeedback->delete();
            }

            $feedback = ComplaintFeedback::create([
                'complaint_id' => $complaint->id,
                'house_id' => $house->id,
                'overall_rating' => $request->overall_rating,
                'rating_score' => $this->getRatingScore($request->overall_rating),
                'comments' => $request->comments,
                'feedback_date' => now(),
                'entered_at' => now(),
                'submitted_by' => $house->house_no ?? $house->name ?? 'User',
                'submitted_via' => 'app',
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('API Complaint Feedback Error', [
                'complaint_id' => $complaint->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit feedback. Please try again.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Feedback submitted successfully',
            'data' => $feedback
        ]);
    }

    /**
     * Withdraw a complaint that has not been assigned to a technician yet.
     *
     * The complaint row is soft deleted so it disappears from the resident app
     * entirely; its attachments are removed from storage.
     */
    public function cancel(Request $request, $id)
    {
        $house = $request->input('authenticated_house') ?: $request->user();

        if (!$house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Please login again.'], 401);
        }

        $query = Complaint::where('id', $id);
        $this->applyHouseHistoryScope($query, $house);
        $complaint = $query->first();

        if (!$complaint) {
            return response()->json(['success' => false, 'message' => 'Complaint not found'], 404);
        }

        if ((int) $complaint->house_id !== (int) $house->id) {
            return response()->json([
                'success' => false,
                'message' => 'Only the resident who registered this complaint can cancel it.',
            ], 403);
        }

        if (!$this->canCancel($complaint, $house)) {
            return response()->json([
                'success' => false,
                'message' => 'This complaint can no longer be cancelled because it is already being handled.',
            ], 409);
        }

        DB::beginTransaction();
        try {
            $this->deleteComplaintAttachments($complaint);

            ComplaintLog::create([
                'complaint_id' => $complaint->id,
                'action' => 'cancelled',
                'remarks' => 'Complaint cancelled by resident via app',
            ]);

            $complaint->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('API Complaint Cancel Error', [
                'complaint_id' => $complaint->id,
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel complaint.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Complaint cancelled successfully.',
        ]);
    }

    /**
     * A complaint can be withdrawn only by the resident who filed it, while it
     * is still unassigned and no technician is working on it.
     */
    private function canCancel(Complaint $complaint, $house): bool
    {
        if ((int) $complaint->house_id !== (int) $house->id) {
            return false;
        }

        if (!empty($complaint->assigned_employee_id)) {
            return false;
        }

        return in_array($complaint->status, ['unassigned', 'new'], true);
    }

    /**
     * Remove all stored files and rows for a complaint's attachments.
     */
    private function deleteComplaintAttachments(Complaint $complaint): void
    {
        $service = app(ImageStorageService::class);

        foreach ($complaint->attachments()->get() as $attachment) {
            $service->delete($attachment->file_path, $attachment->provider);
            $attachment->delete();
        }
    }

    /**
     * Mark complaint as completed by resident.
     */
    public function markCompleted(Request $request, $id)
    {
        $house = $this->getAuthenticatedHouse($request);
        if (!$house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $complaint = Complaint::where('id', $id)
            ->where('house_id', $house->id)
            ->first();

        if (!$complaint) {
            return response()->json(['success' => false, 'message' => 'Complaint not found or unauthorized'], 403);
        }

        if (!in_array($complaint->status, ['assigned', 'in_progress', 'work_performa', 'maint_performa', 'product_na'])) {
            return response()->json(['success' => false, 'message' => 'Complaint cannot be marked completed in current status.'], 400);
        }

        $complaint->status = 'resolved';
        $complaint->closed_at = now();
        $complaint->save();

        try {
            // `complaint_logs.action_by` is NOT NULL and there is no
            // `log_date` column, so the previous payload threw and the
            // completion entry was silently lost. Write a valid row instead.
            $logEmployeeId = $complaint->assigned_employee_id
                ?: \App\Models\Employee::query()->value('id');

            if ($logEmployeeId) {
                \App\Models\ComplaintLog::create([
                    'complaint_id' => $complaint->id,
                    'action' => 'resolved',
                    'remarks' => 'Marked as completed by resident via app',
                    'action_by' => $logEmployeeId,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('API markCompleted log failed', [
                'complaint_id' => $complaint->id,
                'message' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Task marked as completed successfully',
            'data' => [
                'id' => $complaint->id,
                'status' => $complaint->status,
            ]
        ]);
    }

    /**
     * Upload one or more attachments to an existing complaint.
     */
    public function uploadAttachments(Request $request, $id)
    {
        $house = $request->input('authenticated_house') ?: $request->user();

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $complaint = Complaint::where('id', $id)->where('house_id', $house->id)->first();

        if (! $complaint) {
            return response()->json(['success' => false, 'message' => 'Complaint not found or unauthorized'], 403);
        }

        $stored = $this->storeAttachments($request, $complaint->id);

        if (empty($stored)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid attachments were uploaded.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Attachments uploaded successfully',
            'attachments' => $stored,
        ], 201);
    }

    /**
     * Delete an attachment belonging to a complaint owned by the house.
     */
    public function deleteAttachment(Request $request, $id, $attachmentId)
    {
        $house = $request->input('authenticated_house') ?: $request->user();

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $complaint = Complaint::where('id', $id)->where('house_id', $house->id)->first();

        if (! $complaint) {
            return response()->json(['success' => false, 'message' => 'Complaint not found or unauthorized'], 403);
        }

        $attachment = \App\Models\ComplaintAttachment::where('id', $attachmentId)
            ->where('complaint_id', $complaint->id)
            ->first();

        if (! $attachment) {
            return response()->json(['success' => false, 'message' => 'Attachment not found'], 404);
        }

        app(ImageStorageService::class)->delete($attachment->file_path, $attachment->provider);
        $attachment->delete();

        return response()->json(['success' => true, 'message' => 'Attachment deleted']);
    }

    private function getRatingScore($rating)
    {
        return match (strtolower($rating)) {
            'excellent' => 5,
            'good' => 4,
            'satisfied' => 3,
            'fair' => 2,
            'poor' => 1,
            default => 0,
        };
    }

    /**
     * Store any uploaded attachments for a complaint.
     * Accepts files under keys "attachments[]", "attachments" or "files[]".
     *
     * @return array<int, array<string, mixed>>
     */
    private function storeAttachments(Request $request, int $complaintId): array
    {
        $files = [];

        foreach (['attachments', 'files', 'images'] as $key) {
            $incoming = $request->file($key);

            if ($incoming === null) {
                continue;
            }

            $files = array_merge($files, is_array($incoming) ? $incoming : [$incoming]);
        }

        if (empty($files)) {
            return [];
        }

        $service = app(ImageStorageService::class);
        $stored = [];

        foreach ($files as $file) {
            if (! $file instanceof \Illuminate\Http\UploadedFile || ! $file->isValid()) {
                continue;
            }

            $result = $service->store($file, 'complaints');

            if ($result['path'] === null) {
                Log::warning('Attachment rejected during complaint registration', [
                    'complaint_id' => $complaintId,
                    'error' => $result['error'],
                ]);

                continue;
            }

            $attachment = \App\Models\ComplaintAttachment::create([
                'complaint_id' => $complaintId,
                'file_path' => $result['path'],
                'provider' => $result['provider'],
                'original_name' => $result['original_name'],
                'mime' => $result['mime'],
                'size' => $result['size'],
                'uploaded_at' => now(),
            ]);

            $stored[] = [
                'id' => $attachment->id,
                'url' => $attachment->file_url,
                'path' => $result['path'],
                'original_name' => $result['original_name'],
                'mime' => $result['mime'],
                'size' => $result['size'],
            ];
        }

        return $stored;
    }

    private function feedbackWindowOpen(Complaint $complaint): bool
    {
        if (!in_array($complaint->status, ['resolved', 'closed'], true)) {
            return false;
        }

        $closedAt = $complaint->closed_at ?: $complaint->updated_at;

        return $closedAt && !$closedAt->copy()->addHours(24)->isPast();
    }

    private function canSubmitResidentFeedback(Complaint $complaint): bool
    {
        return $this->feedbackWindowOpen($complaint) && !$this->residentFeedbackExists($complaint->id);
    }

    private function residentFeedbackExists(int $complaintId): bool
    {
        return ComplaintFeedback::where('complaint_id', $complaintId)
            ->whereNull('deleted_at')
            ->get()
            ->contains(fn ($feedback) => $feedback->isResidentSubmitted());
    }

    private function officeFeedbackQuery(int $complaintId)
    {
        return ComplaintFeedback::where('complaint_id', $complaintId)
            ->whereNull('deleted_at')
            ->get()
            ->filter(fn ($feedback) => $feedback->isOfficeSubmitted());
    }

    /**
     * Serialize the feedback that should be shown for a complaint.
     *
     * Resident feedback takes priority over office-entered feedback, and
     * soft-deleted rows are ignored.
     */
    private function serializeFeedback(Complaint $complaint): ?array
    {
        $feedbacks = $complaint->feedback()
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->get();

        $feedback = $feedbacks->first(fn ($item) => $item->isResidentSubmitted())
            ?? $feedbacks->first();

        if (!$feedback) {
            return null;
        }

        return [
            'rating' => $feedback->rating_score,
            'stars' => $feedback->rating_score . ' Stars',
            'comments' => $feedback->comments,
            'status' => $feedback->overall_rating_display,
            'submitted_via' => $feedback->submitted_via,
            'is_resident_submitted' => $feedback->isResidentSubmitted(),
            'date' => $feedback->created_at->timezone('Asia/Karachi')->format('d M Y, h:i A'),
        ];
    }

    /**
     * Serialize a complaint's attachments for API output.
     *
     * @return array<int, array<string, mixed>>
     */
    private function serializeAttachments(Complaint $complaint): array
    {
        return $complaint->attachments()->orderBy('id')->get()->map(function ($attachment) {
            return [
                'id' => $attachment->id,
                'url' => $attachment->file_url,
                'original_name' => $attachment->original_name,
                'mime' => $attachment->mime,
                'size' => $attachment->file_size,
                'is_image' => $attachment->isImage(),
                'uploaded_at' => optional($attachment->uploaded_at)->timezone('Asia/Karachi')->format('d M Y, h:i A'),
            ];
        })->toArray();
    }
}
