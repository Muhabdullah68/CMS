<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\FrontendUser;
use App\Models\House;
use App\Services\HouseProvisioningService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use App\Models\LoginHistory;
use Laravel\Sanctum\PersonalAccessToken;

class HouseAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
            'fcm_token' => 'nullable|string|max:255',
        ]);

        $house = House::where('username', $request->username)->first();

        // An approved app registration is stored as a portal identity by the
        // admin approval workflow, so on the first sign in it is bridged into
        // a house identity the mobile API can use. The admin side is left
        // exactly as it is.
        $portalUser = FrontendUser::where('username', $request->username)->first();

        if ($portalUser && (int) $portalUser->status !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Account is inactive'
            ], 403);
        }

        if (! $house || ! HouseProvisioningService::hasUsablePassword($house->password)) {
            if ($portalUser) {
                $house = app(HouseProvisioningService::class)->provision($portalUser);
            }
        }

        if (! $house || ! Hash::check($request->password, $house->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        if ($house->status !== 1) {
             return response()->json([
                'success' => false,
                'message' => 'Account is inactive'
            ], 403);
        }

        // Delete existing tokens if you want single session, or keep them
        // $house->tokens()->delete();

        // Update FCM token if provided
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
                'username' => $house->username,
                'house_no' => $house->house_no,
                'name' => $house->name,
                'city_id' => $house->city_id,
                'sector_id' => $house->sector_id,
                'password_age' => $daysOld,
                'unit' => 'days',
                'password_renewal_required' => $daysOld >= $renewalDays,
                'password_hard_locked' => $daysOld >= ($renewalDays + 5),
            ]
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
                'username' => $house->username,
                'house_no' => $house->house_no,
                'name' => $house->name,
                'phone' => $house->phone,
                'address' => $house->address,
                'city_id' => $house->city_id,
                'city_name' => $house->city->name ?? null,
                'sector_id' => $house->sector_id,
                'sector_name' => $house->sector->name ?? null,
                'status' => $house->status,
                'password_age' => $daysOld,
                'password_renewal_required' => $daysOld >= $renewalDays,
            ],
        ]);
    }

    /**
     * POST /house/profile — update the editable parts of the profile.
     */
    public function updateProfile(Request $request)
    {
        $house = $this->resolveHouse($request);

        if (! $house) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'phone' => ['nullable', 'string', 'regex:/^[0-9]{11}$/'],
            'address' => 'nullable|string|max:500',
        ]);

        // Only apply the fields that were actually provided so a partial
        // payload never wipes existing values.
        foreach (['name', 'phone', 'address'] as $field) {
            if ($request->has($field)) {
                $house->{$field} = $validated[$field] ?? null;
            }
        }

        $house->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'user' => [
                'id' => $house->id,
                'username' => $house->username,
                'house_no' => $house->house_no,
                'name' => $house->name,
                'phone' => $house->phone,
                'address' => $house->address,
            ],
        ]);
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

        $base = \App\Models\Complaint::where('house_id', $house->id);

        $total = (clone $base)->count();
        $open = (clone $base)->whereNotIn('status', [\App\Models\Complaint::STATUS_RESOLVED])->count();
        $resolved = (clone $base)->where('status', \App\Models\Complaint::STATUS_RESOLVED)->count();

        $latest = (clone $base)
            ->with(['assignedEmployee:id,name', 'category:id,name'])
            ->orderByDesc('created_at')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'total_complaints' => $total,
                'open_complaints' => $open,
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

        $house->loadMissing(['city:id,name,cme_id', 'sector:id,name']);

        $cmeName = null;
        if ($house->city && $house->city->cme_id) {
            $cmeName = \Illuminate\Support\Facades\DB::table('cmes')
                ->where('id', $house->city->cme_id)
                ->value('name');
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $house->id,
                'house_no' => $house->house_no,
                'name' => $house->name,
                'phone' => $house->phone,
                'address' => $house->address,
                'type' => $house->type,
                'status' => (int) $house->status,
                'city_id' => $house->city_id,
                'city_name' => $house->city->name ?? null,
                'sector_id' => $house->sector_id,
                'sector_name' => $house->sector->name ?? null,
                'cme_name' => $cmeName,
                'complaints_total' => \App\Models\Complaint::where('house_id', $house->id)->count(),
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
            'new_password' => 'required|min:8',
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
