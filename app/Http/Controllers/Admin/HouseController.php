<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\House;
use App\Models\Complaint;
use App\Models\City;
use App\Models\Sector;
use App\Models\Office;
use App\Models\HouseUnit;
use App\Models\TransferRequest;
use App\Services\Export\XlsxExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Traits\LocationFilterTrait;
use Exception;

class HouseController extends Controller
{
    use LocationFilterTrait;
    /**
     * Display a listing of the houses.
     */
    public function index(Request $request)
    {
        try {
            $query = House::query();

            // Search functionality
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('username', 'like', "%{$search}%")
                      ->orWhere('house_no', 'like', "%{$search}%")
                      ->orWhere('name', 'like', "%{$search}%")
                      ->orWhere('type', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%");
                });
            }

            // Filter by city (GE Group)
            if ($request->has('city_id') && !empty($request->city_id)) {
                $query->where('city_id', $request->city_id);
            }

            // Filter by sector (GE Node)
            if ($request->has('sector_id') && !empty($request->sector_id)) {
                $query->where('sector_id', $request->sector_id);
            }

            // Filter by status
            if ($request->has('status') && $request->status !== null && $request->status !== '') {
                $query->where('status', $request->status);
            }

            $user = Auth::user();
            $this->filterHousesByLocation($query, $user);

            $houses = $query->with(['city', 'sector'])->orderBy('id', 'desc')->paginate(10)->withQueryString();
            
            // Get cities and sectors for filter dropdowns based on user permissions
            $cityIds = $this->getUserCityIds($user);
            $sectorIds = $this->getUserSectorIds($user);

            $citiesQuery = City::query();
            if (Schema::hasColumn('cities', 'status')) {
                $citiesQuery->where('status', 1);
            }
            if ($cityIds !== null) {
                $citiesQuery->whereIn('id', $cityIds);
            }
            $cities = $citiesQuery->orderBy('name')->get();

            $sectorsQuery = Sector::query();
            if (Schema::hasColumn('sectors', 'status')) {
                $sectorsQuery->where('status', 1);
            }
            if ($sectorIds !== null) {
                $sectorsQuery->whereIn('id', $sectorIds);
            }
            $sectors = $sectorsQuery->orderBy('name')->get();

            if ($request->ajax()) {
                $sections = view('admin.houses.index', compact('houses', 'cities', 'sectors'))->renderSections();
                return response()->json([
                    'html' => $sections['content'] ?? '',
                    'total' => $houses->total(),
                    'pagination' => $houses->links()->toHtml()
                ]);
            }
            
            return view('admin.houses.index', compact('houses', 'cities', 'sectors'));
        } catch (\Exception $e) {
            Log::error('HouseController index error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            if ($request->ajax()) {
                return response()->json(['error' => 'Error loading houses: ' . $e->getMessage()], 500);
            }

            throw $e;
        }
    }

    /**
     * Show the form for creating a new house.
     */
    public function create()
    {
        $user = Auth::user();
        $cityIds = $this->getUserCityIds($user);

        $citiesQuery = City::where('status', 1);
        if ($cityIds !== null) {
            $citiesQuery->whereIn('id', $cityIds);
        }
        $cities = $citiesQuery->orderBy('name')->get();
        
        $defaultCityId = !empty($user->city_ids) ? $user->city_ids[0] : null;
        $defaultSectorId = !empty($user->sector_ids) ? $user->sector_ids[0] : null;
        
        return view('admin.houses.create', compact('cities', 'defaultCityId', 'defaultSectorId'));
    }

    /**
     * Store a newly created house in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'nullable|string|max:150|unique:houses,username',
            'house_no' => 'required|string|max:150',
            'name' => 'nullable|string|max:255',
            'phone' => array_merge(['nullable'], $this->contactNumberRules('phone')),
            'password' => 'nullable|string|min:8',
            'city_id' => 'required|exists:cities,id',
            'sector_id' => 'required|exists:sectors,id',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|in:0,1',
            'type' => 'nullable|string|max:100',
        ], [
            'phone.regex' => 'Phone number must be exactly 11 digits (e.g. 03001234567).',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // One physical house (house_no + GE Group + GE Node) may have only one
        // active record, regardless of how it is created.
        $duplicateHouse = House::whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower(trim((string) $request->house_no))])
            ->where('city_id', (int) $request->city_id)
            ->where('sector_id', (int) $request->sector_id)
            ->exists();

        if ($duplicateHouse) {
            $message = 'This house number already exists in the selected GE Group and GE Node. Edit the existing house instead of adding a duplicate.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => ['house_no' => [$message]],
                ], 422);
            }
            return redirect()->back()
                ->withErrors(['house_no' => $message])
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $house = House::create([
                'username' => $request->username,
                'house_no' => trim((string) $request->house_no),
                'name' => $request->name,
                'phone' => $request->phone,
                'password' => $request->password, // Will be hashed by mutator
                'city_id' => $request->city_id,
                'sector_id' => $request->sector_id,
                'address' => $request->address,
                'status' => $request->status ?? 1,
                'type' => $request->type,
            ]);

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'House created successfully.',
                    'house' => $house
                ]);
            }

            return redirect()->route('admin.houses.index')
                ->with('success', 'House created successfully.');

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating house: ' . $e->getMessage());
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error creating house: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Error creating house: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified house.
     */
    public function show(House $house)
    {
        $house->load(['city', 'sector']);
        
        if (request()->ajax() && request()->header('Accept') === 'text/html') {
            return view('admin.houses.show', compact('house'));
        }
        
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'house' => $house
            ]);
        }
        
        return view('admin.houses.show', compact('house'));
    }

    /**
     * Show the form for editing the specified house.
     */
    public function edit(House $house)
    {
        $user = Auth::user();
        $cityIds = $this->getUserCityIds($user);
        $sectorIds = $this->getUserSectorIds($user);

        // Filter cities
        $citiesQuery = City::where('status', 1);
        if ($cityIds !== null) {
            $citiesQuery->whereIn('id', $cityIds);
        }
        $cities = $citiesQuery->orderBy('name')->get();

        // Filter sectors
        $sectorsQuery = Sector::where('status', 1)->where('city_id', $house->city_id);
        if ($sectorIds !== null) {
            $sectorsQuery->whereIn('id', $sectorIds);
        }
        $sectors = $sectorsQuery->orderBy('name')->get();

        $offices = Office::where('status', 1)->orderBy('office_name')->get();
        $allSectors = Sector::where('status', 1)->orderBy('city_id')->orderBy('name')->get();
        $units = HouseUnit::where('is_occupied', true)
            ->orderBy('city_id')
            ->orderBy('house_no')
            ->limit(500)
            ->get();

        return view('admin.houses.edit', compact('house', 'cities', 'sectors', 'offices', 'allSectors', 'units'));
    }

    /**
     * Update the specified house in storage.
     */
    public function update(Request $request, House $house)
    {
        $validator = Validator::make($request->all(), [
            'username' => ['nullable', 'string', 'max:150', Rule::unique('houses')->ignore($house->id)],
            'house_no' => 'required|string|max:150',
            'name' => 'nullable|string|max:255',
            'phone' => array_merge(['nullable'], $this->contactNumberRules('phone', $house)),
            'mobile_primary' => array_merge(['nullable'], $this->contactNumberRules('mobile_primary', $house)),
            'mobile_secondary' => 'nullable|regex:/^[0-9]{11}$/',
            'cnic' => 'nullable|digits:13',
            'p_no' => 'nullable|string|max:30',
            'rank' => 'nullable|string|max:50',
            'unit_name' => 'nullable|string|max:100',
            'unit_id' => 'nullable|exists:house_units,id',
            'office_id' => 'nullable|exists:offices,id',
            'password' => ['nullable', 'string', \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()->symbols()],
            'city_id' => 'required|exists:cities,id',
            'sector_id' => 'required|exists:sectors,id',
            'address' => 'nullable|string|max:500',
            'status' => 'required|in:0,1',
            'type' => 'nullable|string|max:100',
        ], [
            'phone.regex' => 'Phone number must be exactly 11 digits (e.g. 03001234567).',
            'cnic.digits' => 'CNIC must be exactly 13 digits.',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // One physical house (house_no + GE Group + GE Node) may have only one
        // active record. Return a friendly validation error instead of the raw
        // active_house_key unique-index violation on update.
        $duplicateHouse = House::whereNull('deleted_at')
            ->where('id', '!=', $house->id)
            ->whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower(trim((string) $request->house_no))])
            ->where('city_id', (int) $request->city_id)
            ->where('sector_id', (int) $request->sector_id)
            ->exists();

        if ($duplicateHouse) {
            $message = 'This house number already exists in the selected GE Group and GE Node. Edit the existing house instead of adding a duplicate.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => ['house_no' => [$message]],
                ], 422);
            }
            return redirect()->back()
                ->withErrors(['house_no' => $message])
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $unit = null;
            if ($request->filled('unit_id')) {
                $unit = HouseUnit::withTrashed()->find($request->unit_id);
            }

            if (! $unit) {
                $unit = HouseUnit::firstOrCreate(
                    [
                        'house_no' => $request->house_no,
                        'city_id' => $request->city_id,
                        'sector_id' => $request->sector_id,
                    ],
                    [
                        'office_id' => $request->office_id,
                        'is_occupied' => true,
                    ]
                );
            }

            $updateData = [
                'username' => $request->username,
                'house_no' => $unit->house_no,
                'name' => $request->name,
                'phone' => $request->mobile_primary ?: $request->phone,
                'mobile_primary' => $request->mobile_primary,
                'mobile_secondary' => $request->mobile_secondary,
                'cnic' => $request->cnic,
                'p_no' => $request->p_no,
                'rank' => $request->rank,
                'unit_name' => $request->unit_name,
                'city_id' => $unit->city_id,
                'sector_id' => $unit->sector_id,
                'office_id' => $request->office_id ?: $unit->office_id,
                'current_unit_id' => $unit->id,
                'address' => $request->address,
                'status' => $request->status,
                'type' => $request->type,
            ];

            // Only update password if provided
            if ($request->filled('password')) {
                $updateData['password'] = $request->password; // Will be hashed by mutator
                $updateData['password_updated_at'] = now();
            }

            $house->update($updateData);

            $unit->is_occupied = true;
            if (! $unit->office_id && $request->office_id) {
                $unit->office_id = $request->office_id;
            }
            $unit->save();

            DB::commit();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'House updated successfully.',
                    'house' => $house
                ]);
            }

            return redirect()->route('admin.houses.index')
                ->with('success', 'House updated successfully.');
                
        } catch (Exception $e) {
            DB::rollBack();
            
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error updating house: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Error updating house: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Validate phone / mobile_primary inputs: accept the legacy "NA" placeholder
     * or an 11-digit number, and reject numbers already saved on another active
     * house. When editing, an unchanged value is allowed so pre-existing
     * duplicate data does not block unrelated edits.
     *
     * @return array<int, callable>
     */
    private function contactNumberRules(string $field, ?House $house = null): array
    {
        return [
            function ($attribute, $value, $fail) {
                $value = trim((string) $value);
                if ($value === '' || strtolower($value) === 'na') {
                    return;
                }
                if (! preg_match('/^[0-9]{11}$/', $value)) {
                    $fail('Phone number must be exactly 11 digits (e.g. 03001234567).');
                }
            },
            function ($attribute, $value, $fail) use ($field, $house) {
                $value = trim((string) $value);
                if ($value === '' || strtolower($value) === 'na') {
                    return;
                }
                if ($house && strtolower(trim((string) $house->{$field})) === strtolower($value)) {
                    return;
                }

                $exists = House::whereNull('deleted_at')
                    ->when($house, fn ($q) => $q->where('id', '!=', $house->id))
                    ->where(function ($q) use ($value) {
                        $q->where('phone', $value)->orWhere('mobile_primary', $value);
                    })
                    ->exists();

                if ($exists) {
                    $fail('This number is already saved for another house. Please enter a different number.');
                }
            },
        ];
    }

    /**
     * Live duplicate check for the house create/edit forms.
     */
    public function checkNumber(Request $request)
    {
        $field = (string) $request->input('field', '');
        $value = trim((string) $request->input('value', ''));

        $messages = [
            'house_no' => 'This house number already exists in the selected GE Group and GE Node.',
            'phone' => 'This number is already saved for another house.',
            'mobile_primary' => 'This number is already saved for another house.',
        ];

        if (! array_key_exists($field, $messages) || $value === '' || strtolower($value) === 'na') {
            return response()->json(['available' => true]);
        }

        // On edit, an unchanged value must not be flagged even when legacy data
        // already contains the same number on multiple houses.
        $initial = trim((string) $request->input('initial', ''));
        if ($request->filled('exclude_id') && $initial !== ''
            && strtolower($initial) === strtolower($value)) {
            return response()->json(['available' => true]);
        }

        $query = House::whereNull('deleted_at');
        if ($request->filled('exclude_id')) {
            $query->where('id', '!=', (int) $request->input('exclude_id'));
        }

        if ($field === 'house_no') {
            $cityId = $request->input('city_id');
            $sectorId = $request->input('sector_id');
            if (! $cityId || ! $sectorId) {
                return response()->json(['available' => true]);
            }
            $query->whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower($value)])
                ->where('city_id', (int) $cityId)
                ->where('sector_id', (int) $sectorId);
        } else {
            if (! preg_match('/^[0-9]{11}$/', $value)) {
                return response()->json(['available' => true]);
            }
            $query->where(function ($q) use ($value) {
                $q->where('phone', $value)->orWhere('mobile_primary', $value);
            });
        }

        $conflict = $query->first(['id', 'house_no', 'name']);

        return response()->json([
            'available' => ! $conflict,
            'message' => $conflict
                ? $messages[$field] . ' (Currently saved for house ' . ($conflict->house_no ?: '#' . $conflict->id) . '.)'
                : null,
        ]);
    }

    /**
     * Transfer a resident to a new unit. The registration number and the
     * resident identity stay the same; only the physical unit changes, so the
     * new unit's complaint history becomes visible to the same resident.
     */
    public function transfer(Request $request, House $house)
    {
        $validated = $request->validate([
            'to_unit_id' => 'nullable|exists:house_units,id',
            'to_city_id' => 'nullable|exists:cities,id',
            'to_sector_id' => 'nullable|exists:sectors,id',
            'to_office_id' => 'nullable|exists:offices,id',
            'to_house_no' => 'nullable|string|max:150',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $target = null;
        if (! empty($validated['to_unit_id'])) {
            $target = HouseUnit::withTrashed()->find($validated['to_unit_id']);
        } elseif (! empty($validated['to_house_no']) && ! empty($validated['to_city_id']) && ! empty($validated['to_sector_id'])) {
            // Only units that already exist in House Management can be used.
            $target = HouseUnit::withTrashed()
                ->where('house_no', $validated['to_house_no'])
                ->where('city_id', $validated['to_city_id'])
                ->where('sector_id', $validated['to_sector_id'])
                ->first();
        }

        if (! $target) {
            return back()->with('error', 'Select an existing unit from House Management.');
        }

        DB::transaction(function () use ($house, $target, $validated) {
            $oldUnitId = $house->current_unit_id;

            $house->update([
                'current_unit_id' => $target->id,
                'house_no' => $target->house_no,
                'city_id' => $target->city_id,
                'sector_id' => $target->sector_id,
                'office_id' => $validated['to_office_id'] ?? $target->office_id ?? $house->office_id,
            ]);

            $target->is_occupied = true;
            if (! $target->office_id && ! empty($validated['to_office_id'])) {
                $target->office_id = $validated['to_office_id'];
            }
            $target->save();

            if ($oldUnitId && $oldUnitId !== $target->id) {
                $stillUsed = House::where('current_unit_id', $oldUnitId)
                    ->whereKeyNot($house->id)
                    ->exists();

                if (! $stillUsed) {
                    HouseUnit::whereKey($oldUnitId)->update(['is_occupied' => false]);
                }
            }

            TransferRequest::create([
                'house_id' => $house->id,
                'from_unit_id' => $oldUnitId,
                'to_unit_id' => $target->id,
                'to_city_id' => $target->city_id,
                'to_sector_id' => $target->sector_id,
                'to_office_id' => $target->office_id,
                'to_house_no' => $target->house_no,
                'status' => 'completed',
                'admin_notes' => $validated['admin_notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
        });

        return redirect()->route('admin.houses.show', $house)
            ->with('success', 'Resident transferred to the new unit.');
    }

    /**
     * Admin password reset for a resident account.
     */
    public function resetPassword(Request $request, House $house)
    {
        $validated = $request->validate([
            'password' => ['required', 'string', \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()->symbols()],
        ]);

        $house->password = $validated['password'];
        $house->password_updated_at = now();
        $house->save();

        $house->tokens()->delete();

        return redirect()->route('admin.houses.show', $house)
            ->with('success', 'Password reset successfully.');
    }

    /**
     * Remove the specified house from storage.
     */
    public function destroy($id)
    {
        try {
            $house = House::findOrFail($id);
            
            Log::info('Attempting to soft delete house ID: ' . $house->id);
            
            $house->delete(); // Soft delete
            Log::info('House soft deleted successfully for ID: ' . $house->id);

            if (request()->ajax() || request()->wantsJson() || request()->header('Accept') === 'application/json') {
                return response()->json([
                    'success' => true,
                    'message' => 'House deleted successfully.'
                ]);
            }

            return redirect()->route('admin.houses.index')
                ->with('success', 'House deleted successfully.');

        } catch (Exception $e) {
            Log::error('Error deleting house ID ' . ($house->id ?? $id) . ': ' . $e->getMessage());
            
            if (request()->ajax() || request()->wantsJson() || request()->header('Accept') === 'application/json') {
                return response()->json([
                    'success' => false,
                    'message' => 'Error deleting house: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()
                ->with('error', 'Error deleting house: ' . $e->getMessage());
        }
    }

    /**
     * Get sectors by city (AJAX)
     */
    public function getSectorsByCity(Request $request)
    {
        $user = Auth::user();
        $cityId = $request->input('city_id');
        
        if (!$cityId || $cityId <= 0) {
            return response()->json(['sectors' => []]);
        }

        $query = Sector::where('city_id', '=', $cityId)
            ->where('status', '=', 1);

        // Apply data isolation
        $sectorIds = $this->getUserSectorIds($user);
        if ($sectorIds !== null) {
            $query->whereIn('id', $sectorIds);
        }

        $sectors = $query->orderBy('name', 'asc')->get(['id', 'name']);
        
        return response()->json(['sectors' => $sectors]);
    }

    /**
     * Export houses to a real Excel (.xlsx) workbook.
     */
    public function export(Request $request, XlsxExporter $xlsx)
    {
        $user = Auth::user();
        $query = House::query();

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('house_no', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Filter by city (GE Group)
        if ($request->has('city_id') && !empty($request->city_id)) {
            $query->where('city_id', $request->city_id);
        }

        // Filter by sector (GE Node)
        if ($request->has('sector_id') && !empty($request->sector_id)) {
            $query->where('sector_id', $request->sector_id);
        }

        // Filter by status
        if ($request->has('status') && $request->status !== null && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $this->filterHousesByLocation($query, $user);

        $houses = $query->with(['city', 'sector'])
            ->orderBy('id', 'asc')
            ->lazyById(500, 'houses.id', 'id');

        $fileName = 'houses_export_' . date('Y-m-d') . '.xlsx';

        $columns = [
            'ID',
            'House No',
            'Resident Name',
            'Username',
            'Phone',
            'GE Group (City)',
            'GE Node (Sector)',
            'Type',
            'Address',
            'Status',
            'Created Date'
        ];

        $rows = (function () use ($houses) {
            foreach ($houses as $house) {
                yield [
                    (string) $house->id,
                    (string) ($house->house_no ?? 'N/A'),
                    $house->name ?? 'N/A',
                    $house->username ?? 'N/A',
                    (string) ($house->phone ?? 'N/A'),
                    $house->city ? $house->city->name : 'N/A',
                    $house->sector ? $house->sector->name : 'N/A',
                    $house->type ?? 'N/A',
                    $house->address ?? 'N/A',
                    $house->status === 1 ? 'Active' : 'Inactive',
                    $house->created_at ? $house->created_at->format('Y-m-d') : 'N/A',
                ];
            }
        })();

        return $xlsx->downloadResponse($fileName, $columns, $rows, 'Houses');
    }

    /**
     * Download sample CSV for house import
     */
    public function downloadSample()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="house_import_sample.csv"',
        ];

        $columns = ['House No', 'Resident Name', 'Username', 'Phone', 'GE Group', 'GE Node', 'Type', 'Address', 'Status'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, $columns);

            $sampleCity = City::first()?->name ?? 'Isld Maint';
            $sampleSector = Sector::first()?->name ?? 'Sector A';

            fputcsv($file, [
                'H-101',
                'Ali Khan',
                'h101_ali',
                '03001234567',
                $sampleCity,
                $sampleSector,
                'Resident',
                'House 101, Street 5',
                'Active'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Import houses from CSV/Excel file
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|extensions:csv,txt,xls,xlsx|max:10240',
        ], [
            'file.required' => 'Please select a CSV or Excel file to import.',
            'file.extensions' => 'The file must be a CSV or Excel format (.csv, .xls, .xlsx).',
        ]);

        $file = $request->file('file');
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        $rows = [];

        if (in_array($extension, ['xlsx', 'xls'])) {
            if ($xlsx = \Shuchkin\SimpleXLSX::parse($path)) {
                $rows = $xlsx->rows();
            } else {
                return redirect()->back()->with('error', 'Unable to parse Excel file: ' . \Shuchkin\SimpleXLSX::parseError());
            }
        } else {
            // Read CSV file
            $handle = fopen($path, 'r');
            if (!$handle) {
                return redirect()->back()->with('error', 'Unable to open file.');
            }

            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") {
                rewind($handle);
            }

            $delimiter = ',';
            $firstLine = fgetcsv($handle, 2000, ',');
            if (!$firstLine || count($firstLine) < 2) {
                rewind($handle);
                if ($bom === "\xEF\xBB\xBF") {
                    fread($handle, 3);
                }
                $firstLine = fgetcsv($handle, 2000, ';');
                $delimiter = ';';
            }

            if ($firstLine) {
                $rows[] = $firstLine;
                while (($data = fgetcsv($handle, 2000, $delimiter)) !== false) {
                    $rows[] = $data;
                }
            }
            fclose($handle);
        }

        if (empty($rows) || count($rows) < 2) {
            return redirect()->back()->with('error', 'File is empty or missing data rows.');
        }

        $header = array_shift($rows); // First row is header
        $headerMap = [];
        foreach ($header as $index => $colName) {
            $cleanCol = strtolower(trim(preg_replace('/[^a-zA-Z0-9_]/', '', str_replace([' ', '-'], '_', (string)$colName))));
            if ($cleanCol !== '') {
                $headerMap[$cleanCol] = $index;
            }
        }

        $cities = City::all()->keyBy(fn($item) => strtolower(trim($item->name)));
        $citiesById = City::all()->keyBy('id');
        $sectors = Sector::all()->keyBy(fn($item) => strtolower(trim($item->name)));
        $sectorsById = Sector::all()->keyBy('id');

        $imported = 0;
        $skipped = 0;

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                if (!is_array($row) || array_filter($row, fn($val) => trim((string)$val) !== '') === []) {
                    continue;
                }

                $getValue = function($key) use ($headerMap, $row) {
                    if (isset($headerMap[$key]) && isset($row[$headerMap[$key]])) {
                        return trim((string)$row[$headerMap[$key]]);
                    }
                    return null;
                };

                $houseNo = $getValue('house_no') ?? $getValue('houseno') ?? ($row[0] ?? null);
                $name = $getValue('resident_name') ?? $getValue('name') ?? ($row[1] ?? null);
                $username = $getValue('username') ?? ($row[2] ?? null);
                $phone = $getValue('phone') ?? ($row[3] ?? null);
                $cityVal = $getValue('ge_group') ?? $getValue('city') ?? $getValue('city_id') ?? ($row[4] ?? null);
                $sectorVal = $getValue('ge_node') ?? $getValue('sector') ?? $getValue('sector_id') ?? ($row[5] ?? null);
                $type = $getValue('type') ?? ($row[6] ?? null);
                $address = $getValue('address') ?? ($row[7] ?? null);
                $statusVal = $getValue('status') ?? ($row[8] ?? '1');

                if ($houseNo === null) {
                    $skipped++;
                    continue;
                }

                $houseNo = trim((string)$houseNo);

                // Clean string and filter out non-printable ASCII/junk
                if (preg_match('/[^\x20-\x7E\t\r\n]/', $houseNo)) {
                    $houseNo = preg_replace('/[^\x20-\x7E]/', '', $houseNo);
                }

                if (empty($houseNo)) {
                    $skipped++;
                    continue;
                }

                // City lookup
                $cityId = $this->matchCity($cityVal, $citiesById->values());

                // Sector lookup
                $sectorId = $this->matchSector($sectorVal, $cityId, $sectorsById->values());

                // Phone
                if (!empty($phone)) {
                    $phone = preg_replace('/[^0-9]/', '', (string)$phone);
                    if (strlen($phone) === 10 && str_starts_with($phone, '3')) {
                        $phone = '0' . $phone;
                    } elseif (strlen($phone) === 12 && str_starts_with($phone, '92')) {
                        $phone = '0' . substr($phone, 2);
                    }
                }

                // Check duplicate (case/whitespace-insensitive, matching the
                // active_house_key unique index)
                $existing = House::whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower($houseNo)])
                    ->where('city_id', $cityId)
                    ->where('sector_id', $sectorId)
                    ->first();

                if ($existing) {
                    $skipped++;
                    continue;
                }

                // Status
                $status = 1;
                if ($statusVal !== null && in_array(strtolower(trim((string)$statusVal)), ['0', 'inactive', 'false', 'disabled'], true)) {
                    $status = 0;
                }

                House::create([
                    'house_no' => $houseNo,
                    'name' => $name ? (string)$name : null,
                    'username' => $username ? (string)$username : null,
                    'phone' => $phone,
                    'city_id' => $cityId,
                    'sector_id' => $sectorId,
                    'type' => $type ? (string)$type : null,
                    'address' => $address ? (string)$address : null,
                    'status' => $status,
                ]);

                $imported++;
            }

            DB::commit();

            $msg = "Successfully imported {$imported} house(s).";
            if ($skipped > 0) {
                $msg .= " Skipped {$skipped} empty/invalid row(s).";
            }

            return redirect()->route('admin.houses.index')->with('success', $msg);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error("House import failed: " . $e->getMessage());
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    private function matchCity($cityVal, $cities)
    {
        if (empty($cityVal)) return $cities->first()->id ?? null;
        if (is_numeric($cityVal)) {
            $cityObj = $cities->firstWhere('id', (int)$cityVal);
            if ($cityObj) return $cityObj->id;
        }

        $clean = strtolower(trim(preg_replace('/\s+/', ' ', str_replace(["\xc2\xa0", "\xa0"], ' ', (string)$cityVal))));
        if (empty($clean)) return $cities->first()->id ?? null;

        // 1. Direct name match
        foreach ($cities as $city) {
            $cName = strtolower(trim(preg_replace('/\s+/', ' ', str_replace(["\xc2\xa0", "\xa0"], ' ', $city->name))));
            if ($cName === $clean) return $city->id;
        }

        // 2. Alias matching
        if (str_contains($clean, 'isld') || str_contains($clean, 'islab') || str_contains($clean, 'islamabad') || str_contains($clean, 'islambad')) {
            $isldCity = $cities->first(fn($c) => str_contains(strtolower($c->name), 'isld') || str_contains(strtolower($c->name), 'islamabad'));
            if ($isldCity) return $isldCity->id;
        }

        // 3. Substring match
        foreach ($cities as $city) {
            $cName = strtolower(trim(preg_replace('/\s+/', ' ', str_replace(["\xc2\xa0", "\xa0"], ' ', $city->name))));
            if (str_contains($clean, $cName) || str_contains($cName, $clean)) {
                return $city->id;
            }
        }

        return $cities->first()->id ?? null;
    }

    private function matchSector($sectorVal, $cityId, $sectors)
    {
        if (empty($sectorVal)) {
            if ($cityId) {
                $firstCitySec = $sectors->where('city_id', $cityId)->first();
                if ($firstCitySec) return $firstCitySec->id;
            }
            return $sectors->first()->id ?? null;
        }

        if (is_numeric($sectorVal)) {
            $secObj = $sectors->firstWhere('id', (int)$sectorVal);
            if ($secObj) return $secObj->id;
        }

        $clean = strtolower(trim(preg_replace('/\s+/', ' ', str_replace(["\xc2\xa0", "\xa0"], ' ', (string)$sectorVal))));
        if (empty($clean)) {
            if ($cityId) {
                $firstCitySec = $sectors->where('city_id', $cityId)->first();
                if ($firstCitySec) return $firstCitySec->id;
            }
            return $sectors->first()->id ?? null;
        }

        // Filter sectors by cityId first
        $citySectors = $cityId ? $sectors->where('city_id', $cityId) : $sectors;
        if ($citySectors->isEmpty()) {
            $citySectors = $sectors;
        }

        // 1. Exact cleaned match in city sectors
        foreach ($citySectors as $sec) {
            $sName = strtolower(trim(preg_replace('/\s+/', ' ', str_replace(["\xc2\xa0", "\xa0"], ' ', $sec->name))));
            if ($sName === $clean) return $sec->id;
        }

        // 2. Global exact match if city sectors match failed
        foreach ($sectors as $sec) {
            $sName = strtolower(trim(preg_replace('/\s+/', ' ', str_replace(["\xc2\xa0", "\xa0"], ' ', $sec->name))));
            if ($sName === $clean) return $sec->id;
        }

        // 3. Islamabad / Isld / Complaint Office fuzzy alias match
        if (str_contains($clean, 'isld') || str_contains($clean, 'islambad') || str_contains($clean, 'islamabad') || str_contains($clean, 'isl')) {
            $isldSec = $citySectors->first(fn($s) => str_contains(strtolower($s->name), 'isld') || str_contains(strtolower($s->name), 'islamabad'));
            if (!$isldSec) {
                $isldSec = $sectors->first(fn($s) => str_contains(strtolower($s->name), 'isld') || str_contains(strtolower($s->name), 'islamabad'));
            }
            if ($isldSec) return $isldSec->id;
        }

        // 4. Word-by-word substring match within city sectors
        $cleanWords = explode(' ', $clean);
        foreach ($citySectors as $sec) {
            $sName = strtolower(trim(preg_replace('/\s+/', ' ', str_replace(["\xc2\xa0", "\xa0"], ' ', $sec->name))));
            foreach ($cleanWords as $word) {
                if (strlen($word) > 3 && str_contains($sName, $word)) {
                    return $sec->id;
                }
            }
        }

        // 5. Fallback: first sector of that city
        if ($cityId) {
            $firstCitySec = $sectors->where('city_id', $cityId)->first();
            if ($firstCitySec) return $firstCitySec->id;
        }

        return $sectors->first()->id ?? null;
    }

    /**
     * Return previous complaints linked to a house (read-only).
     */
    public function complaints(Request $request, House $house)
    {
        $accessible = House::where('id', $house->id)->where('status', 1);
        $this->filterHousesByLocation($accessible, Auth::user());

        if (! $accessible->exists()) {
            abort(403, 'This house is outside your access scope.');
        }

        $complaints = Complaint::with(['category', 'complaintTitle', 'assignedEmployee'])
            ->where('house_id', $house->id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->map(function (Complaint $complaint) {
                return [
                    'id' => $complaint->id,
                    'ticket' => $complaint->ticket_number,
                    'title' => $complaint->complaintTitle->title ?? $complaint->category->name ?? 'Complaint',
                    'category' => $complaint->category->name ?? '',
                    'status' => $complaint->status_display,
                    'employee' => $complaint->assignedEmployee->name ?? '',
                    'date' => $complaint->created_at?->format('d M Y'),
                    'url' => route('admin.complaints.show', $complaint->id),
                ];
            });

        return response()->json(['complaints' => $complaints]);
    }

    /**
     * Search active houses via AJAX (Select2 autocomplete)
     */
    public function search(Request $request)
    {
        $user = Auth::user();
        $query = House::with(['city', 'sector'])->where('status', 1);

        // Apply location filter scoping
        $this->filterHousesByLocation($query, $user);

        // Filter by GE Group (city_id) if provided
        if ($request->filled('city_id')) {
            $query->where('city_id', $request->city_id);
        }

        // Filter by GE Node (sector_id) if provided
        if ($request->filled('sector_id')) {
            $query->where('sector_id', $request->sector_id);
        }

        // Search by term (house_no, name, or phone)
        $term = trim($request->input('q', $request->input('search', '')));
        if (!empty($term)) {
            $query->where(function ($q) use ($term) {
                $q->where('house_no', 'like', "%{$term}%")
                  ->orWhere('name', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%")
                  ->orWhere('address', 'like', "%{$term}%");
            });
        }

        $houses = $query->orderBy('house_no', 'asc')
            ->limit(100)
            ->get();

        // One physical house should appear once. Resident/app identity rows
        // (created_via=app) duplicate the master house and confuse assignment.
        $houses = $houses
            ->groupBy(function ($house) {
                return implode('|', [
                    trim((string) $house->house_no),
                    (string) ($house->city_id ?? ''),
                    (string) ($house->sector_id ?? ''),
                ]);
            })
            ->map(function ($group) {
                return $group->sortBy(function ($house) {
                    $isAppIdentity = strtolower((string) ($house->created_via ?? '')) === 'app';
                    $hasResidentIdentity = !empty($house->username) || !empty($house->registration_no);
                    // Prefer the canonical/master house record over resident-app rows.
                    return ($isAppIdentity ? 1 : 0) * 10 + ($hasResidentIdentity ? 1 : 0);
                })->first();
            })
            ->sortBy(fn ($house) => (string) $house->house_no)
            ->take(30)
            ->values();

        $results = $houses->map(function ($house) {
            $locationInfo = [];
            if ($house->city) {
                $locationInfo[] = $house->city->name;
            }
            if ($house->sector) {
                $locationInfo[] = $house->sector->name;
            }
            $locStr = !empty($locationInfo) ? ' (' . implode(' - ', $locationInfo) . ')' : '';

            return [
                'id' => $house->id,
                'text' => $house->house_no . $locStr,
                'house_no' => $house->house_no,
                'name' => $house->name,
                'phone' => $house->phone,
                'address' => $house->address,
                'city_id' => $house->city_id,
                'sector_id' => $house->sector_id,
            ];
        });

        return response()->json([
            'results' => $results
        ]);
    }
}
