<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\House;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Support\RegistrationNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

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
            'cnic' => ['required', 'digits:13'],
            'mobile_primary' => ['required', 'digits:11'],
            'mobile_secondary' => ['nullable', 'digits:11'],
            'address' => 'required|string|max:500',
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
            'cnic_front' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'cnic_back' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        $cnicExists = House::where('cnic', $validated['cnic'])->exists()
            || RegistrationRequest::where('cnic', $validated['cnic'])
                ->whereIn('status', ['pending', 'approved'])
                ->exists();
        if ($cnicExists) {
            return response()->json([
                'success' => false,
                'message' => 'This CNIC is already registered.',
                'errors' => ['cnic' => ['This CNIC is already registered.']],
            ], 422);
        }

        $phones = array_filter([
            $validated['mobile_primary'],
            $validated['mobile_secondary'] ?? null,
        ]);

        $phoneExists = House::where(function ($q) use ($phones) {
            $q->whereIn('mobile_primary', $phones)
                ->orWhereIn('mobile_secondary', $phones)
                ->orWhereIn('phone', $phones);
        })->exists()
            || RegistrationRequest::whereIn('status', ['pending', 'approved'])
                ->where(function ($q) use ($phones) {
                    $q->whereIn('mobile_primary', $phones)
                        ->orWhereIn('mobile_secondary', $phones);
                })
                ->exists();

        if ($phoneExists) {
            return response()->json([
                'success' => false,
                'message' => 'One of these mobile numbers is already registered.',
                'errors' => ['mobile_primary' => ['One of these mobile numbers is already registered.']],
            ], 422);
        }

        // Block only while another request for the same identity is pending;
        // a previously rejected request may be re-submitted.
        $pendingExists = RegistrationRequest::where('status', 'pending')
            ->where(function ($q) use ($validated) {
                $q->where('cnic', $validated['cnic'])
                    ->orWhere('mobile_primary', $validated['mobile_primary']);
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

        $registrationNo = RegistrationNumber::generate();

        $registration = RegistrationRequest::create([
            'registration_no' => $registrationNo,
            'name' => $validated['name'],
            'username' => $registrationNo,
            'email' => null,
            'phone' => $validated['mobile_primary'],
            'cnic' => $validated['cnic'],
            'mobile_primary' => $validated['mobile_primary'],
            'mobile_secondary' => $validated['mobile_secondary'] ?? null,
            'address' => $validated['address'],
            'cnic_front_path' => $cnicFrontPath,
            'cnic_back_path' => $cnicBackPath,
            'password' => $validated['password'],
            'preferred_cme_ids' => [],
            'preferred_city_ids' => [],
            'preferred_sector_ids' => [],
            'status' => 'pending',
            'created_via' => 'app',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Registration submitted. Please send the official letter to HQ DWCE for approval.',
            'registration_no' => $registration->registration_no,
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
                'message' => 'A registration number, CNIC or mobile number is required.',
            ], 422);
        }

        $registration = RegistrationRequest::where('registration_no', $lookup)
            ->orWhere('cnic', $lookup)
            ->orWhere('mobile_primary', $lookup)
            ->orWhere('username', $lookup)
            ->orWhere('email', $lookup)
            ->latest()
            ->first();

        if (! $registration) {
            return response()->json([
                'success' => true,
                'status' => 'not_found',
                'message' => 'No registration request found for that reference.',
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => $registration->status,
            'registration_no' => $registration->registration_no,
            'rejection_reason' => $registration->rejection_reason,
            'submitted_at' => $registration->created_at?->toIso8601String(),
            'reviewed_at' => $registration->reviewed_at?->toIso8601String(),
        ]);
    }
}
