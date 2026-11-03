<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\House;
use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RegistrationApiController extends Controller
{
    /**
     * POST /registration/register
     *
     * Mobile self-service sign-up. Stores the request in the SAME queue the
     * public website uses (`registration_requests`) so a single admin
     * approval workflow serves both surfaces.
     *
     * The password is stored hashed. Note `RegistrationRequest` casts
     * `password => 'hashed'`, so we hand it the PLAIN value and let the cast
     * hash it exactly once.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|min:11|max:20',
            'password' => 'required|string|min:8|confirmed',
            'cme_id' => 'nullable|exists:cmes,id',
            'city_id' => 'nullable|exists:cities,id',
            'sector_ids' => 'nullable|array',
            'sector_ids.*' => 'exists:sectors,id',
            'address' => 'nullable|string|max:500',
            'cnic_front' => 'required|image|mimes:jpg,jpeg,png,jpg|max:5120',
            'cnic_back' => 'required|image|mimes:jpg,jpeg,png,jpg|max:5120',
        ]);

        // Uniqueness against every identity store that can sign in.
        $usernameTaken = House::where('username', $validated['username'])->exists()
            || User::where('username', $validated['username'])->exists();
        if ($usernameTaken) {
            return response()->json([
                'success' => false,
                'message' => 'This username is already in use.',
                'errors' => ['username' => ['This username is already in use.']],
            ], 422);
        }

        $emailTaken = User::where('email', $validated['email'])->exists()
            || RegistrationRequest::where('email', $validated['email'])
                ->where('status', 'approved')->exists();
        if ($emailTaken) {
            return response()->json([
                'success' => false,
                'message' => 'This email is already registered.',
                'errors' => ['email' => ['This email is already registered.']],
            ], 422);
        }

        // Block only while another request for the same identity is pending;
        // a previously rejected request may be re-submitted.
        $pendingExists = RegistrationRequest::where('status', 'pending')
            ->where(function ($q) use ($validated) {
                $q->where('username', $validated['username'])
                  ->orWhere('email', $validated['email']);
            })
            ->exists();
        if ($pendingExists) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a registration request pending approval.',
            ], 409);
        }

        $cnicFrontPath = null;
        $cnicBackPath = null;

        if ($request->hasFile('cnic_front')) {
            $file = $request->file('cnic_front');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $name = 'cnic-front-' . Str::uuid() . '.' . strtolower($ext);
            $cnicFrontPath = $file->storeAs('registration/cnic', $name, 'public');
        }

        if ($request->hasFile('cnic_back')) {
            $file = $request->file('cnic_back');
            $ext = $file->getClientOriginalExtension() ?: 'jpg';
            $name = 'cnic-back-' . Str::uuid() . '.' . strtolower($ext);
            $cnicBackPath = $file->storeAs('registration/cnic', $name, 'public');
        }

        $registration = RegistrationRequest::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
            'cnic_front_path' => $cnicFrontPath,
            'cnic_back_path' => $cnicBackPath,
            'password' => $validated['password'],
            'preferred_cme_ids' => ! empty($validated['cme_id']) ? [(int) $validated['cme_id']] : [],
            'preferred_city_ids' => ! empty($validated['city_id']) ? [(int) $validated['city_id']] : [],
            'preferred_sector_ids' => array_map('intval', $validated['sector_ids'] ?? []),
            'status' => 'pending',
            'created_via' => 'app',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Registration submitted. You will receive a response within 1-3 days.',
            'reference' => $registration->id,
            'status' => 'pending',
        ], 201);
    }

    /**
     * GET /registration/status?lookup=usernameOrEmail
     *
     * Returns the latest request's status so the app can show the user where
     * they are: pending / approved / rejected / not_found.
     */
    public function status(Request $request)
    {
        $lookup = trim((string) $request->query('lookup', ''));

        if ($lookup === '') {
            return response()->json([
                'success' => false,
                'message' => 'A username or email is required.',
            ], 422);
        }

        $registration = RegistrationRequest::where('username', $lookup)
            ->orWhere('email', $lookup)
            ->latest()
            ->first();

        if (! $registration) {
            return response()->json([
                'success' => true,
                'status' => 'not_found',
                'message' => 'No registration request found for that username or email.',
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => $registration->status,
            'rejection_reason' => $registration->rejection_reason,
            'submitted_at' => $registration->created_at?->toIso8601String(),
            'reviewed_at' => $registration->reviewed_at?->toIso8601String(),
        ]);
    }
}
