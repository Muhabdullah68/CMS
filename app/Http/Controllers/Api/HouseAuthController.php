<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FrontendUser;
use App\Models\House;
use App\Services\HouseProvisioningService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use App\Models\LoginHistory;
use Laravel\Sanctum\PersonalAccessToken;

class HouseAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'mobile' => 'nullable|string|max:20',
            'username' => 'nullable|string|max:150',
            'password' => 'required',
            'fcm_token' => 'nullable|string|max:255',
        ]);

        $login = trim((string) ($request->input('mobile') ?: $request->input('username')));

        if ($login === '') {
            return response()->json([
                'success' => false,
                'message' => 'Your official mobile number is required.',
            ], 422);
        }

        // Five incorrect attempts for the same official number from the same
        // network are followed by a 15 second cooldown. Successful sign-ins
        // clear the counter so a resident is never locked out for using the
        // app normally. Failures are remembered for 15 minutes so a slow
        // connection cannot make the counter lapse before the fifth attempt.
        $throttleKey = 'house-login:' . Str::lower($login) . '|' . $request->ip();

        if ($this->cooldownActive($throttleKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Too many incorrect attempts. For your security, please wait 15 seconds and try again.',
                'retry_after' => $this->cooldownRemaining($throttleKey),
            ], 429);
        }

        // Mobile number is the primary login. Username/phone/cnic are kept for
        // legacy accounts and for residents whose record predates the app flow.
        $house = House::withTrashed()
            ->where('mobile_primary', $login)
            ->orWhere('mobile_secondary', $login)
            ->orWhere('phone', $login)
            ->orWhere('username', $login)
            ->orWhere('cnic', $login)
            ->orWhere('registration_no', $login)
            ->first();

        // A pending or rejected resident may already have a house row (for
        // example from an import) that has no usable password. Look up the
        // registration in that case too, so the real reason is shown instead of
        // a misleading "Invalid credentials".
        if (! $house || ! HouseProvisioningService::hasUsablePassword($house->password)) {
            $registration = \App\Models\RegistrationRequest::whereIn('status', ['pending', 'approved', 'rejected'])
                ->where(function ($query) use ($login) {
                    $query->where('mobile_primary', $login)
                        ->orWhere('mobile_secondary', $login)
                        ->orWhere('cnic', $login)
                        ->orWhere('registration_no', $login)
                        ->orWhere('username', $login);
                })
                ->latest('id')
                ->first();

            if ($registration) {
                if ($registration->status === 'approved') {
                    // Repair an existing row that has no usable password, or
                    // create the app-side identity for a fresh approval.
                    $house = app(HouseProvisioningService::class)->provisionFromRegistration($registration);
                } elseif ($registration->password
                    && Hash::check($request->password, $registration->password)) {
                    RateLimiter::clear($this->failureKey($throttleKey));

                    if ($registration->status === 'rejected') {
                        return $this->rejectedLoginResponse(
                            $registration->registration_no,
                            $registration->rejection_reason
                        );
                    }

                    // The credentials are correct, but the request has not been
                    // approved yet. Tell the resident instead of "Invalid
                    // credentials" so they know to wait / contact the office.
                    return response()->json([
                        'success' => false,
                        'message' => 'Registration is still pending approval. Please send the official letter to HQ DWCE.',
                        'status' => 'pending',
                        'registration_no' => $registration->registration_no,
                    ], 403);
                }
            }
        }

        // Legacy bridge: portal identities created by the old approval workflow.
        if (! $house) {
            $portalUser = FrontendUser::where('username', $login)
                ->orWhere('phone', $login)
                ->first();

            if ($portalUser && (int) $portalUser->status !== 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Account is inactive',
                ], 403);
            }

            if ($portalUser) {
                $house = app(HouseProvisioningService::class)->provision($portalUser);
            }
        }

        if (! $house || ! HouseProvisioningService::hasUsablePassword($house->password)) {
            return $this->failedLoginResponse($throttleKey);
        }

        if (! Hash::check($request->password, $house->password)) {
            return $this->failedLoginResponse($throttleKey);
        }

        // An approval that was later rejected must not keep working just
        // because an old active house row still exists. The most recent review
        // decision wins: a newer re-approval restores access.
        $latestReview = $this->latestReviewedRegistration($house);
        if ($latestReview && $latestReview->status === 'rejected') {
            RateLimiter::clear($this->failureKey($throttleKey));

            return $this->rejectedLoginResponse(
                $latestReview->registration_no ?: $house->registration_no,
                $latestReview->rejection_reason
            );
        }

        if ($house->deleted_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Account is inactive',
            ], 403);
        }

        if ((int) $house->status !== 1) {
            if ($house->approval_state === 'rejected') {
                return $this->rejectedLoginResponse(
                    $house->registration_no,
                    $latestReview?->rejection_reason
                );
            }

            return response()->json([
                'success' => false,
                'message' => 'Account is inactive',
            ], 403);
        }

        if ($house->approval_state !== 'approved') {
            if ($house->approval_state === 'rejected') {
                return $this->rejectedLoginResponse(
                    $house->registration_no,
                    $latestReview?->rejection_reason
                );
            }

            return response()->json([
                'success' => false,
                'message' => 'Registration is still pending approval. Please send the official letter to HQ DWCE.',
                'status' => $house->approval_state,
                'registration_no' => $house->registration_no,
            ], 403);
        }

        // Credentials are valid: forget this number's failed attempts.
        RateLimiter::clear($this->failureKey($throttleKey));
        RateLimiter::clear($this->lockKey($throttleKey));

        if ($request->filled('fcm_token')) {
            $house->fcm_token = $request->fcm_token;
            $house->save();
        }

        $token = $house->createToken('house-app-token')->plainTextToken;

        LoginHistory::create([
            'user_id' => $house->id,
            'user_type' => get_class($house),
            'username' => $house->username,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'source' => 'app',
        ]);

        $renewalDays = config('auth.password_renewal_days');
        $daysOld = $house->password_updated_at ? $house->password_updated_at->diffInDays(now()) : 0;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $house->id,
                'registration_no' => $house->registration_no,
                'username' => $house->username,
                'house_no' => $house->house_no,
                'name' => $house->name,
                'phone' => $house->mobile_primary ?: $house->phone,
                'mobile_primary' => $house->mobile_primary,
                'mobile_secondary' => $house->mobile_secondary,
                'cnic' => $house->cnic,
                'p_no' => $house->p_no,
                'rank' => $house->rank,
                'unit_name' => $house->unit_name,
                'city_id' => $house->city_id,
                'sector_id' => $house->sector_id,
                'office_id' => $house->office_id,
                'approval_state' => $house->approval_state,
                'password_age' => $daysOld,
                'unit' => 'days',
                'password_renewal_required' => $daysOld >= $renewalDays,
                'password_hard_locked' => $daysOld >= ($renewalDays + 5),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        // The app authenticates through the manual bearer-token middleware, which
        // does not set currentAccessToken() on the model, so the token has to be
        // looked up from the Authorization header and revoked directly. Calling
        // $user->currentAccessToken()->delete() here threw a 500 on every logout.
        $token = $request->bearerToken();

        if ($token) {
            $accessToken = PersonalAccessToken::findToken($token);

            if ($accessToken) {
                $accessToken->delete();
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }

    /**
     * GET /house/profile — full profile for the signed-in house.
     */
    public function profile(Request $request)
    {
        $house = $this->resolveHouse($request);

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $house->loadMissing(['city:id,name', 'sector:id,name']);

        $renewalDays = config('auth.password_renewal_days');
        $daysOld = $house->password_updated_at ? $house->password_updated_at->diffInDays(now()) : 0;

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $house->id,
                'registration_no' => $house->registration_no,
                'username' => $house->username,
                'house_no' => $house->house_no,
                'name' => $house->name,
                'phone' => $house->mobile_primary ?: $house->phone,
                'mobile_primary' => $house->mobile_primary,
                'mobile_secondary' => $house->mobile_secondary,
                'cnic' => $house->cnic,
                'p_no' => $house->p_no,
                'rank' => $house->rank,
                'unit_name' => $house->unit_name,
                'address' => $house->address,
                'city_id' => $house->city_id,
                'city_name' => $house->city->name ?? null,
                'sector_id' => $house->sector_id,
                'sector_name' => $house->sector->name ?? null,
                'office_id' => $house->office_id,
                'approval_state' => $house->approval_state,
                'status' => $house->status,
                'password_age' => $daysOld,
                'password_renewal_required' => $daysOld >= $renewalDays,
            ],
        ]);
    }

    /**
     * POST /house/profile — profile details are read-only in the app.
     *
     * The complaint office owns the master record (name, official numbers and
     * unit allocation), so the app must never change it. Residents can still
     * change their password through /house/change-password.
     */
    public function updateProfile(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'Profile details can only be changed by the complaint office.',
        ], 403);
    }

    /**
     * GET /house/summary — live numbers for the resident home dashboard.
     *
     * Every value is read from the real tables so the dashboard never shows
     * placeholder figures: complaints filed by this house, how many are still
     * open, how many were addressed, unread notifications and the latest
     * complaint for the "continue tracking" card.
     */
    public function summary(Request $request)
    {
        $house = $this->resolveHouse($request);

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $base = $this->complaintHistoryQuery($house);

        $total = (clone $base)->count();
        $open = (clone $base)->whereNotIn('status', [\App\Models\Complaint::STATUS_RESOLVED])->count();
        $resolved = (clone $base)->where('status', \App\Models\Complaint::STATUS_RESOLVED)->count();
        $inProgress = (clone $base)->whereIn('status', [
            \App\Models\Complaint::STATUS_IN_PROGRESS,
            \App\Models\Complaint::STATUS_WORK_PERFORMA,
            \App\Models\Complaint::STATUS_MAINT_PERFORMA,
            \App\Models\Complaint::STATUS_PRODUCT_NA,
        ])->count();

        $latest = (clone $base)
            ->with(['assignedEmployee:id,name', 'category:id,name'])
            ->orderByDesc('created_at')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'total_complaints' => $total,
                'open_complaints' => $open,
                'in_progress_complaints' => $inProgress,
                'resolved_complaints' => $resolved,
                'unread_notifications' => $house->unreadNotifications()->count(),
                'latest_complaint' => $latest ? [
                    'id' => $latest->id,
                    'ticket_number' => $latest->ticket_number,
                    'title' => $latest->title ?? ($latest->complaintTitle ? $latest->complaintTitle->title : 'Complaint'),
                    'category' => $latest->category ? $latest->category->name : null,
                    'status' => $latest->mapped_status,
                    'status_label' => $latest->status_display,
                    'created_at' => $latest->created_at->timezone('Asia/Karachi')->format('d M Y, h:i A'),
                    'assigned_employee' => $latest->assignedEmployee ? $latest->assignedEmployee->name : null,
                ] : null,
            ],
        ]);
    }

    /**
     * GET /house/property — the resident's property / unit record.
     *
     * Location fields are the ones the admin side uses to route complaints
     * (city + sector), so the app shows the same values the office sees.
     */
    public function property(Request $request)
    {
        $house = $this->resolveHouse($request);

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $house->loadMissing([
            'city:id,name,cme_id',
            'sector:id,name',
            'office:id,office_name,cme_id',
            'currentUnit:id,house_no,office_id',
            'currentUnit.office:id,office_name,cme_id',
        ]);

        $office = $house->office ?: $house->currentUnit?->office;
        $cmeId = $house->city?->cme_id ?: $office?->cme_id;
        $cmeName = $cmeId
            ? \Illuminate\Support\Facades\DB::table('cmes')->where('id', $cmeId)->value('name')
            : null;

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $house->id,
                'house_no' => $house->house_no,
                'unit_no' => $house->currentUnit?->house_no ?: $house->house_no,
                'unit_id' => $house->current_unit_id,
                'name' => $house->name,
                'phone' => $house->mobile_primary ?: $house->phone,
                'address' => $house->address,
                'type' => $house->type,
                'status' => (int) $house->status,
                'city_id' => $house->city_id,
                'city_name' => $house->city->name ?? null,
                'ge_name' => $house->city->name ?? null,
                'sector_id' => $house->sector_id,
                'sector_name' => $house->sector->name ?? null,
                'office_id' => $office?->id,
                'office_name' => $office?->office_name,
                'cme_name' => $cmeName,
                // Complaint history follows the physical unit, so a new
                // resident sees what happened in the same house before.
                'complaints_total' => $this->complaintHistoryQuery($house)->count(),
            ],
        ]);
    }

    /**
     * POST /house/fcm-token — store (or refresh) this device's push token.
     *
     * The app calls this after Firebase hands it a token, and again
     * whenever Firebase rotates it, so notifications keep reaching the
     * device that the house is actually signed in on.
     */
    public function updateFcmToken(Request $request)
    {
        $house = $this->resolveHouse($request);

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'fcm_token' => 'required|string|max:255',
        ]);

        $house->fcm_token = $validated['fcm_token'];
        $house->save();

        return response()->json([
            'success' => true,
            'message' => 'Push token saved',
        ]);
    }

    /**
     * DELETE /house/fcm-token — stop sending push notifications to this
     * device (used on sign-out and when the token is reported invalid).
     */
    public function clearFcmToken(Request $request)
    {
        $house = $this->resolveHouse($request);

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $house->fcm_token = null;
        $house->save();

        return response()->json([
            'success' => true,
            'message' => 'Push token cleared',
        ]);
    }

    /**
     * The latest approval/rejection decision for this resident identity.
     *
     * Pending duplicates are ignored: they do not revoke an existing approval,
     * but a rejection recorded after an approval does.
     */
    private function latestReviewedRegistration(House $house): ?\App\Models\RegistrationRequest
    {
        $identities = array_filter([
            'registration_no' => $house->registration_no,
            'username' => $house->username,
            'cnic' => $house->cnic,
            'mobile_primary' => $house->mobile_primary,
            'mobile_secondary' => $house->mobile_secondary,
        ], fn ($value) => trim((string) $value) !== '');

        if (empty($identities)) {
            return null;
        }

        return \App\Models\RegistrationRequest::query()
            ->whereIn('status', ['approved', 'rejected'])
            ->where(function ($query) use ($identities) {
                foreach ($identities as $column => $value) {
                    $query->orWhere($column, $value);
                }
            })
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * A rejected resident gets a clear rejection message, their registration
     * number, and the office's recorded reason instead of "Invalid credentials".
     */
    private function rejectedLoginResponse(?string $registrationNo = null, ?string $rejectionReason = null): \Illuminate\Http\JsonResponse
    {
        $reason = trim((string) ($rejectionReason ?: ''));
        $message = 'Your registration has been rejected. Please contact the complaint office.';

        return response()->json([
            'success' => false,
            'message' => $reason !== ''
                ? 'Your registration has been rejected. Reason: ' . $reason
                : $message,
            'status' => 'rejected',
            'registration_no' => $registrationNo,
            'rejection_reason' => $reason !== '' ? $reason : null,
        ], 403);
    }

    /**
     * Count one failed sign-in and return the matching response.
     *
     * The fifth consecutive failure immediately starts a full 15 second
     * cooldown so the resident sees a clear reason instead of a generic error,
     * regardless of how slowly the attempts arrived. The failure counter is
     * then reset so another five tries are available after the cooldown.
     */
    private function failedLoginResponse(string $key): \Illuminate\Http\JsonResponse
    {
        $attempts = RateLimiter::hit($this->failureKey($key), 900);

        if ($attempts >= 5) {
            $this->startCooldown($key);

            return response()->json([
                'success' => false,
                'message' => 'Too many incorrect attempts. For your security, please wait 15 seconds and try again.',
                'retry_after' => $this->cooldownRemaining($key),
            ], 429);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid credentials',
            'attempts_remaining' => max(0, 5 - $attempts),
        ], 401);
    }

    /** Key that remembers consecutive failures for this number and network. */
    private function failureKey(string $key): string
    {
        return $key . ':failures';
    }

    /** Key that blocks sign-in while the short cooldown is running. */
    private function lockKey(string $key): string
    {
        return $key . ':lock';
    }

    private function cooldownActive(string $key): bool
    {
        return RateLimiter::tooManyAttempts($this->lockKey($key), 1);
    }

    private function cooldownRemaining(string $key): int
    {
        return max(1, RateLimiter::availableIn($this->lockKey($key)));
    }

    /**
     * Start the full 15 second cooldown and reset the failure count, so the
     * resident gets five fresh attempts once the cooldown expires.
     */
    private function startCooldown(string $key): void
    {
        RateLimiter::clear($this->failureKey($key));
        RateLimiter::hit($this->lockKey($key), 15);
    }

    /**
     * Complaints that belong to this physical house/unit.
     *
     * Mirrors the scope used by the complaint list so the property card and
     * the dashboard always agree, including previous residents' complaints.
     */
    private function complaintHistoryQuery(House $house): \Illuminate\Database\Eloquent\Builder
    {
        $unitId = $house->current_unit_id;

        return \App\Models\Complaint::query()->where(function ($q) use ($house, $unitId) {
            $q->where('house_id', $house->id);

            if ($unitId) {
                $q->orWhere('unit_id', $unitId);
            }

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
     * Resolve the authenticated house from the request (manual auth or user).
     */
    private function resolveHouse(Request $request): ?House
    {
        return $request->input('authenticated_house') ?: $request->user();
    }

    /**
     * Change password for authenticated house
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => ['required', 'string', \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()->symbols()],
            'confirm_password' => 'required|same:new_password',
        ]);

        $house = $request->input('authenticated_house') ?: $request->user();

        if (!$house) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // Verify current password
        if (!Hash::check($request->current_password, $house->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect'
            ], 422);
        }

        // Update password
        $house->password = $request->new_password;
        $house->password_updated_at = now();
        $house->save();

        return response()->json([
            'success' => true,
            'message' => 'Password changed successfully'
        ]);
    }
}
