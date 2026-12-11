<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cme;
use App\Models\FrontendUser;
use App\Models\House;
use App\Models\HouseUnit;
use App\Models\RegistrationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegistrationRequestController extends Controller
{
    /**
     * Display a listing of registration requests.
     */
    public function index(Request $request)
    {
        $query = RegistrationRequest::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('registration_no', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%")
                    ->orWhere('mobile_primary', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $requests = $query
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $pendingCount = RegistrationRequest::where('status', 'pending')->count();

        return view('admin.registration-requests.index', compact('requests', 'pendingCount'));
    }

    /**
     * Display the review history (approved and rejected requests).
     *
     * From here an admin can re-approve a previously rejected request or
     * reject an already approved one.
     */
    public function history(Request $request)
    {
        $query = RegistrationRequest::query()
            ->whereIn('status', ['approved', 'rejected'])
            ->with('reviewedBy');

        if ($request->filled('status') && in_array($request->status, ['approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('registration_no', 'like', "%{$search}%")
                    ->orWhere('cnic', 'like', "%{$search}%")
                    ->orWhere('mobile_primary', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $requests = $query
            ->orderByDesc('reviewed_at')
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        $approvedCount = RegistrationRequest::where('status', 'approved')->count();
        $rejectedCount = RegistrationRequest::where('status', 'rejected')->count();

        return view('admin.registration-requests.history', compact('requests', 'approvedCount', 'rejectedCount'));
    }

    /**
     * Display the specified registration request.
     */
    public function show(RegistrationRequest $registration_request)
    {
        $cmes = Cme::where('status', 1)
            ->with(['cities' => function ($q) {
                $q->where('status', 1)->orderBy('name')->with(['sectors' => function ($s) {
                    $s->where('status', 1)->orderBy('name');
                }]);
            }])
            ->orderBy('name')
            ->get();

        // Resolve the house that is actually stored in the CMS. The approval
        // form must show the CMS house number, never the free text typed at
        // registration time.
        $selectedHouse = old('house_id') ? House::find(old('house_id')) : null;
        if (! $selectedHouse && $registration_request->house_no) {
            $selectedHouse = House::where('house_no', $registration_request->house_no)
                ->when($registration_request->city_id, fn ($q) => $q->where('city_id', $registration_request->city_id))
                ->when($registration_request->sector_id, fn ($q) => $q->where('sector_id', $registration_request->sector_id))
                ->first();
        }

        $approvalHouseId = $selectedHouse?->id;
        $approvalHouseNo = $selectedHouse?->house_no;

        return view('admin.registration-requests.show', [
            'registration' => $registration_request,
            'approvalHouseId' => $approvalHouseId,
            'approvalHouseNo' => $approvalHouseNo,
            'cmes' => $cmes,
            'offices' => \App\Models\Office::where('status', 1)->orderBy('office_name')->get(),
            'units' => \App\Models\HouseUnit::withTrashed()
                ->where('is_occupied', true)
                ->orderBy('city_id')
                ->orderBy('house_no')
                ->limit(500)
                ->get(),
        ]);
    }

    /**
     * Update all the details of a registration request.
     */
    public function update(Request $request, RegistrationRequest $registration_request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'min:11', 'max:20'],
            'cnic' => ['nullable', 'digits:13'],
            'mobile_primary' => ['nullable', 'digits:11'],
            'mobile_secondary' => ['nullable', 'digits:11'],
            'p_no' => ['nullable', 'string', 'max:30'],
            'rank' => ['nullable', 'string', 'max:50'],
            'unit_name' => ['nullable', 'string', 'max:100'],
            'house_no' => ['nullable', 'string', 'max:150'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'office_id' => ['nullable', 'exists:offices,id'],
            'unit_id' => ['nullable', 'exists:house_units,id'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['nullable', 'string', 'min:8'],
            'cme_ids' => ['nullable', 'array'],
            'cme_ids.*' => ['exists:cmes,id'],
            'city_ids' => ['nullable', 'array'],
            'city_ids.*' => ['exists:cities,id'],
            'sector_ids' => ['nullable', 'array'],
            'sector_ids.*' => ['exists:sectors,id'],
        ]);

        if ($registration_request->status === 'pending') {
            $usernameTaken = FrontendUser::where('username', $validated['username'])->exists();
            $emailTaken = ! empty($validated['email'])
                && FrontendUser::where('email', $validated['email'])->exists();

            if ($usernameTaken || $emailTaken) {
                return back()->withErrors([
                    'username' => 'A frontend user with this username or email already exists.',
                ])->withInput();
            }
        }

        $updateData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['mobile_primary'] ?? $validated['phone'] ?? null,
            'cnic' => $validated['cnic'] ?? null,
            'mobile_primary' => $validated['mobile_primary'] ?? null,
            'mobile_secondary' => $validated['mobile_secondary'] ?? null,
            'p_no' => $validated['p_no'] ?? null,
            'rank' => $validated['rank'] ?? null,
            'unit_name' => $validated['unit_name'] ?? null,
            'house_no' => $validated['house_no'] ?? $registration_request->house_no,
            'city_id' => $validated['city_id'] ?? null,
            'sector_id' => $validated['sector_id'] ?? null,
            'office_id' => $validated['office_id'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'address' => $validated['address'] ?? null,
            'preferred_cme_ids' => array_map('intval', $validated['cme_ids'] ?? []),
            'preferred_city_ids' => array_map('intval', $validated['city_ids'] ?? []),
            'preferred_sector_ids' => array_map('intval', $validated['sector_ids'] ?? []),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $registration_request->update($updateData);

        if ($registration_request->status === 'approved') {
            app(\App\Services\HouseProvisioningService::class)
                ->provisionFromRegistration($registration_request->fresh());
        }

        return redirect()
            ->route('admin.registration-requests.show', $registration_request)
            ->with('success', 'Registration request updated successfully.');
    }

    /**
     * Approve a registration request and create the frontend user.
     */
    public function approve(Request $request, RegistrationRequest $registration_request)
    {
        if ($registration_request->status === 'approved') {
            return back()->with('error', 'This request has already been approved.');
        }

        $assignment = $request->validate([
            'p_no' => ['nullable', 'string', 'max:30'],
            'rank' => ['nullable', 'string', 'max:50'],
            'unit_name' => ['nullable', 'string', 'max:100'],
            'house_id' => ['required', 'exists:houses,id'],
            'house_no' => ['nullable', 'string', 'max:150'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'sector_id' => ['nullable', 'exists:sectors,id'],
            'office_id' => ['nullable', 'exists:offices,id'],
            'unit_id' => ['nullable', 'exists:house_units,id'],
        ]);

        if (! empty($assignment['house_id'])) {
            $house = House::find($assignment['house_id']);
            if ($house) {
                // The approval must use the CMS house exactly as stored. If the
                // admin picked a different city/node than the house belongs to,
                // stop instead of silently saving a mismatched location.
                if (! empty($assignment['city_id']) && (int) $assignment['city_id'] !== (int) $house->city_id) {
                    return back()
                        ->with('error', 'The selected house does not belong to the chosen CMES / GE. Select the matching location.')
                        ->withInput();
                }
                if (! empty($assignment['sector_id']) && (int) $assignment['sector_id'] !== (int) $house->sector_id) {
                    return back()
                        ->with('error', 'The selected house does not belong to the chosen GE node. Select the matching node.')
                        ->withInput();
                }

                $assignment['house_no'] = $house->house_no;
                $assignment['city_id'] = $house->city_id;
                $assignment['sector_id'] = $house->sector_id;
                $assignment['office_id'] = $assignment['office_id'] ?: $house->office_id;
                if (empty($assignment['unit_id'])) {
                    $assignment['unit_id'] = $house->current_unit_id;
                }
            }
        }

        $unit = null;
        if (! empty($assignment['unit_id'])) {
            $unit = \App\Models\HouseUnit::find($assignment['unit_id']);
            if ($unit && ! empty($assignment['house_id'])) {
                $house = House::find($assignment['house_id']);
                if ($house && (
                    (int) $unit->city_id !== (int) $house->city_id
                    || (int) $unit->sector_id !== (int) $house->sector_id
                    || (string) $unit->house_no !== (string) $house->house_no
                )) {
                    return back()
                        ->with('error', 'The selected unit does not belong to the selected house.')
                        ->withInput();
                }
            }
        } elseif (! empty($assignment['house_no']) && ! empty($assignment['city_id']) && ! empty($assignment['sector_id'])) {
            // House/unit master data is owned by House Management; approval only
            // identifies an existing unit and never creates one on the fly.
            $unit = \App\Models\HouseUnit::where('house_no', $assignment['house_no'])
                ->where('city_id', $assignment['city_id'])
                ->where('sector_id', $assignment['sector_id'])
                ->first();
        }

        if (! $unit) {
            return back()
                ->with('error', 'Select an existing house/unit from House Management before approving this request.')
                ->withInput();
        }

        $assignment['unit_id'] = $unit->id;
        $assignment['house_no'] = $unit->house_no;
        $assignment['city_id'] = $unit->city_id;
        $assignment['sector_id'] = $unit->sector_id;
        $assignment['office_id'] = $assignment['office_id'] ?: $unit->office_id;

        $existingUser = FrontendUser::where('username', $registration_request->username)->first();

        if ($existingUser && !empty($registration_request->email) && $existingUser->email !== $registration_request->email) {
            return back()->with('error', 'A different frontend user already uses this username.');
        }

        if (!empty($registration_request->email)) {
            $emailTaken = FrontendUser::where('email', $registration_request->email)
                ->when($existingUser, fn ($q) => $q->whereKeyNot($existingUser->getKey()))
                ->exists();

            if ($emailTaken) {
                return back()->with('error', 'A different frontend user already uses this email.');
            }
        }

        $userData = [
            'username' => $registration_request->username,
            'name' => $registration_request->name,
            'email' => $registration_request->email,
            'phone' => $registration_request->mobile_primary ?: $registration_request->phone,
            'password' => $registration_request->password,
            'status' => 1,
            'password_updated_at' => now(),
            'cme_ids' => $registration_request->preferred_cme_ids ?? [],
            'group_ids' => array_values(array_filter([
                $assignment['city_id'] ?? null,
            ])),
            'node_ids' => array_values(array_filter([
                $assignment['sector_id'] ?? null,
            ])),
        ];

        DB::transaction(function () use ($registration_request, $existingUser, $userData, $assignment) {
            if ($existingUser) {
                if (empty($registration_request->password)) {
                    unset($userData['password']);
                }
                $existingUser->update($userData);
            } else {
                FrontendUser::create($userData);
            }

            $registration_request->update(array_merge($assignment, [
                'status' => 'approved',
                'rejection_reason' => null,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'assigned_by' => Auth::id(),
                'assigned_at' => now(),
            ]));
        });

        app(\App\Services\HouseProvisioningService::class)
            ->provisionFromRegistration($registration_request->fresh());

        return $this->redirectAfterReview($request)
            ->with('success', 'Registration approved. The user can now sign in.');
    }

    /**
     * Reject a registration request.
     */
    public function reject(Request $request, RegistrationRequest $registration_request)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($registration_request, $validated) {
            // If this request was previously approved, revoke the portal access
            // that was granted at approval time so the account cannot sign in.
            if ($registration_request->status === 'approved') {
                FrontendUser::where('username', $registration_request->username)
                    ->update(['status' => 0]);
            }

            $registration_request->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return $this->redirectAfterReview($request)
            ->with('success', 'Registration request rejected.');
    }

    /**
     * Send the admin back to the page the review action came from.
     */
    private function redirectAfterReview(Request $request)
    {
        return $request->input('return_to') === 'history'
            ? redirect()->route('admin.registration-requests.history')
            : redirect()->route('admin.registration-requests.index');
    }

    /**
     * Remove the specified registration request.
     *
     * Deleting an approved request must also revoke the access it granted.
     * Otherwise the portal user and the app-created house row stay active, and
     * the same CNIC / mobile number can never be used to register again.
     */
    public function destroy(RegistrationRequest $registration_request)
    {
        DB::transaction(function () use ($registration_request) {
            if (! empty($registration_request->username)) {
                FrontendUser::where('username', $registration_request->username)
                    ->update(['status' => 0]);
            }

            // Only app-created identities are removed here. A house that
            // already belonged to the CMS must never be deleted by a
            // registration-request action.
            $houses = House::query()
                ->where('created_via', 'app')
                ->when($registration_request->registration_no, function ($q) use ($registration_request) {
                    $q->where('registration_no', $registration_request->registration_no);
                }, function ($q) use ($registration_request) {
                    $q->where(function ($identity) use ($registration_request) {
                        if ($registration_request->cnic) {
                            $identity->orWhere('cnic', $registration_request->cnic);
                        }
                        if ($registration_request->mobile_primary) {
                            $identity->orWhere('mobile_primary', $registration_request->mobile_primary);
                        }
                        if ($registration_request->username) {
                            $identity->orWhere('username', $registration_request->username);
                        }
                    });
                })
                ->get();

            foreach ($houses as $house) {
                $unitId = $house->current_unit_id;

                // Invalidate any device sessions and push registration.
                $house->tokens()->delete();
                $house->forceFill(['fcm_token' => null])->save();
                $house->delete();

                if ($unitId && ! House::where('current_unit_id', $unitId)->exists()) {
                    HouseUnit::whereKey($unitId)->update(['is_occupied' => false]);
                }
            }

            $registration_request->delete();
        });

        return redirect()
            ->route('admin.registration-requests.index')
            ->with('success', 'Registration request deleted.');
    }
}
