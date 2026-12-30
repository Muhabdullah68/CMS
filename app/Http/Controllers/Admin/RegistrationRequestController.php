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
            // Only units belonging to the initially selected house are offered;
            // the view refreshes this list whenever the house/location changes.
            'units' => $this->unitsForHouse($selectedHouse),
            'allUnits' => HouseUnit::withTrashed()
                ->where('is_occupied', true)
                ->orderBy('city_id')
                ->orderBy('house_no')
                ->get(['id', 'house_no', 'city_id', 'sector_id'])
                ->map(fn ($unit) => [
                    'id' => $unit->id,
                    'house_no' => $unit->house_no,
                    'city_id' => $unit->city_id,
                    'sector_id' => $unit->sector_id,
                ])
                ->values(),
        ]);
    }

    /**
     * Units that physically belong to the selected house.
     *
     * @return \Illuminate\Support\Collection<int, HouseUnit>
     */
    private function unitsForHouse(?House $house): \Illuminate\Support\Collection
    {
        if (! $house) {
            return collect();
        }

        return HouseUnit::withTrashed()
            ->where('is_occupied', true)
            ->whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower(trim((string) $house->house_no))])
            ->where('city_id', $house->city_id)
            ->where('sector_id', $house->sector_id)
            ->orderBy('city_id')
            ->orderBy('house_no')
            ->get();
    }

    /**
     * Whether a unit physically matches a house (case/whitespace-insensitive).
     */
    private function unitMatchesHouse(?HouseUnit $unit, ?House $house): bool
    {
        if (! $unit || ! $house) {
            return false;
        }

        return (int) $unit->city_id === (int) $house->city_id
            && (int) $unit->sector_id === (int) $house->sector_id
            && strtolower(trim((string) $unit->house_no)) === strtolower(trim((string) $house->house_no));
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
            try {
                DB::transaction(function () use ($registration_request) {
                    app(\App\Services\HouseProvisioningService::class)
                        ->provisionFromRegistration($registration_request->fresh());
                });
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                return back()
                    ->with('error', 'These house credentials already belong to another resident. Remove their access first.')
                    ->withInput();
            } catch (\RuntimeException $e) {
                return back()->with('error', $e->getMessage())->withInput();
            }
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
        ], [
            'house_id.required' => 'Please select a house before approving the request.',
            'house_id.exists' => 'The selected house was not found. Please select a valid house.',
        ]);

        // Optional approval fields: empty values should never block approval.
        foreach (['p_no', 'rank', 'unit_name', 'house_no'] as $optionalField) {
            if (array_key_exists($optionalField, $assignment) && trim((string) $assignment[$optionalField]) === '') {
                $assignment[$optionalField] = null;
            }
        }

        $house = ! empty($assignment['house_id']) ? House::find($assignment['house_id']) : null;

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
            $assignment['office_id'] = ($assignment['office_id'] ?? null) ?: $house->office_id;
            if (empty($assignment['unit_id']) && ! empty($house->current_unit_id)) {
                // Legacy house rows can carry a stale current_unit_id from a
                // different city/node/house. Only auto-fill a genuinely matching unit.
                $autoUnit = HouseUnit::withTrashed()->find($house->current_unit_id);
                if ($this->unitMatchesHouse($autoUnit, $house)) {
                    $assignment['unit_id'] = $autoUnit->id;
                }
            }
        }

        // The unit is a physical allocation, not a condition for creating the
        // resident account. Use it when it can be resolved; otherwise approve
        // without a unit and let the office attach one later.
        $unit = null;
        if (! empty($assignment['unit_id'])) {
            $unit = HouseUnit::withTrashed()->find($assignment['unit_id']);
            if (! $this->unitMatchesHouse($unit, $house)) {
                return back()
                    ->with('error', 'The selected unit does not belong to the selected house.')
                    ->withInput();
            }
        } elseif (! empty($assignment['house_no']) && ! empty($assignment['city_id']) && ! empty($assignment['sector_id'])) {
            // House/unit master data is owned by House Management; approval only
            // identifies an existing unit and never creates one on the fly.
            $unit = HouseUnit::withTrashed()
                ->whereRaw('LOWER(TRIM(house_no)) = ?', [strtolower(trim((string) $assignment['house_no']))])
                ->where('city_id', $assignment['city_id'])
                ->where('sector_id', $assignment['sector_id'])
                ->first();
        }

        if ($unit) {
            $assignment['unit_id'] = $unit->id;
            $assignment['house_no'] = $unit->house_no;
            $assignment['city_id'] = $unit->city_id;
            $assignment['sector_id'] = $unit->sector_id;
            $assignment['office_id'] = ($assignment['office_id'] ?? null) ?: $unit->office_id;
        } else {
            // No physical unit yet: approve with the house identity only.
            $assignment['unit_id'] = null;
        }

        // One physical house belongs to one active resident. A second resident
        // must not be approved until the current one's access is removed.
        $conflict = $this->findHouseOccupantConflict($registration_request, $assignment);

        if ($conflict) {
            $label = $conflict['house_no'] ?: ($assignment['house_no'] ?: 'This house');
            $resident = $conflict['name'] ?: 'another resident';
            $username = $conflict['username'] ? ' (' . $conflict['username'] . ')' : '';

            return back()
                ->with('error', sprintf(
                    'House %s is already assigned to %s%s. Remove their access first, then assign this house.',
                    $label,
                    $resident,
                    $username
                ))
                ->withInput();
        }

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

        // Provisioning must be part of the same transaction as the approval.
        // Previously the request committed as "approved" first, so a unique-key
        // collision during provisioning produced a 500 while the approval still
        // persisted (and a refresh claimed it was already approved).
        try {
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

                app(\App\Services\HouseProvisioningService::class)
                    ->provisionFromRegistration($registration_request->fresh());
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return back()
                ->with('error', 'These house credentials already belong to another active resident. Remove their access first, then approve again.')
                ->withInput();
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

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
            // Revoke every access path that approval granted. This runs for an
            // approved request that is being removed, so the resident is signed
            // out on all devices and cannot sign back in.
            if ($registration_request->status === 'approved') {
                FrontendUser::where('username', $registration_request->username)
                    ->update(['status' => 0]);

                $this->revokeHouseAccess($registration_request);
            }

            $registration_request->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

        return $this->redirectAfterReview($request)
            ->with('success', 'Registration request rejected. The resident has been signed out and the house is free to reassign.');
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
     * Find another active resident already occupying the same physical house
     * or unit, so approval can stop before a second account is created.
     *
     * @param  array<string, mixed>  $assignment
     * @return array{name:?string, username:?string, house_no:?string}|null
     */
    private function findHouseOccupantConflict(RegistrationRequest $registration, array $assignment): ?array
    {
        $unitId = $assignment['unit_id'] ?? null;
        $houseNo = $assignment['house_no'] ?? null;
        $cityId = $assignment['city_id'] ?? null;
        $sectorId = $assignment['sector_id'] ?? null;

        $matchLocation = function ($query) use ($unitId, $houseNo, $cityId, $sectorId) {
            $query->where(function ($match) use ($unitId, $houseNo, $cityId, $sectorId) {
                if ($unitId) {
                    $match->where('unit_id', $unitId);
                }
                if ($houseNo !== null && $houseNo !== '' && $cityId && $sectorId) {
                    $match->orWhere(function ($location) use ($houseNo, $cityId, $sectorId) {
                        $location->where('house_no', $houseNo)
                            ->where('city_id', $cityId)
                            ->where('sector_id', $sectorId);
                    });
                }
            });
        };

        $approvedRequests = RegistrationRequest::query()
            ->whereKeyNot($registration->getKey())
            ->where('status', 'approved')
            ->where($matchLocation)
            ->get();

        foreach ($approvedRequests as $approved) {
            if ($this->isSameApplicant($registration, $approved)) {
                continue;
            }

            return [
                'name' => $approved->name,
                'username' => $approved->username,
                'house_no' => $approved->house_no,
            ];
        }

        $occupants = House::query()
            ->where('status', 1)
            ->where('approval_state', 'approved')
            ->whereNotNull('username')
            ->where('username', '!=', '')
            ->where(function ($match) use ($unitId, $houseNo, $cityId, $sectorId) {
                if ($unitId) {
                    $match->where('current_unit_id', $unitId);
                }
                if ($houseNo !== null && $houseNo !== '' && $cityId && $sectorId) {
                    $match->orWhere(function ($location) use ($houseNo, $cityId, $sectorId) {
                        $location->where('house_no', $houseNo)
                            ->where('city_id', $cityId)
                            ->where('sector_id', $sectorId);
                    });
                }
            })
            ->get();

        foreach ($occupants as $occupant) {
            if ($this->houseBelongsToRegistration($registration, $occupant)) {
                continue;
            }

            return [
                'name' => $occupant->name,
                'username' => $occupant->username,
                'house_no' => $occupant->house_no,
            ];
        }

        return null;
    }

    /**
     * Whether two registrations describe the same person (so re-applying for
     * the same house does not look like a duplicate occupant).
     */
    private function isSameApplicant(RegistrationRequest $first, RegistrationRequest $second): bool
    {
        foreach (['username', 'cnic', 'mobile_primary', 'mobile_secondary'] as $field) {
            $left = $this->normaliseIdentity($first->{$field} ?? null);
            $right = $this->normaliseIdentity($second->{$field} ?? null);

            if ($left !== '' && $left === $right) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether an active house row is the app identity for this registration.
     */
    private function houseBelongsToRegistration(RegistrationRequest $registration, House $house): bool
    {
        foreach (['username', 'registration_no', 'cnic', 'mobile_primary', 'mobile_secondary'] as $field) {
            $left = $this->normaliseIdentity($registration->{$field} ?? null);
            $right = $this->normaliseIdentity($house->{$field} ?? null);

            if ($left !== '' && $left === $right) {
                return true;
            }
        }

        return false;
    }

    private function normaliseIdentity($value): string
    {
        return strtolower(trim((string) $value));
    }

    /**
     * Sign the resident out everywhere and release their house/unit.
     */
    private function revokeHouseAccess(RegistrationRequest $registration): void
    {
        $identities = array_filter([
            'registration_no' => $registration->registration_no,
            'username' => $registration->username,
            'cnic' => $registration->cnic,
            'mobile_primary' => $registration->mobile_primary,
        ], fn ($value) => trim((string) $value) !== '');

        if (empty($identities)) {
            return;
        }

        $houses = House::query()
            ->where(function ($query) use ($identities) {
                foreach ($identities as $column => $value) {
                    $query->orWhere($column, $value);
                }
            })
            ->get();

        foreach ($houses as $house) {
            $unitId = $house->current_unit_id;

            // Invalidate device sessions and push registration.
            $house->tokens()->delete();
            $house->forceFill([
                'status' => 0,
                'approval_state' => 'rejected',
                'fcm_token' => null,
            ])->save();

            // Free the physical unit only when no other active house uses it.
            if ($unitId && ! House::query()
                ->where('current_unit_id', $unitId)
                ->where('status', 1)
                ->exists()) {
                HouseUnit::whereKey($unitId)->update(['is_occupied' => false]);
            }
        }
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
