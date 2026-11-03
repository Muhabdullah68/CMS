<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cme;
use App\Models\FrontendUser;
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

        return view('admin.registration-requests.show', [
            'registration' => $registration_request,
            'cmes' => $cmes,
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
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'min:11', 'max:20'],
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
            $emailTaken = FrontendUser::where('email', $validated['email'])->exists();

            if ($usernameTaken || $emailTaken) {
                return back()->withErrors([
                    'username' => 'A frontend user with this username or email already exists.',
                ])->withInput();
            }
        }

        $updateData = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'preferred_cme_ids' => array_map('intval', $validated['cme_ids'] ?? []),
            'preferred_city_ids' => array_map('intval', $validated['city_ids'] ?? []),
            'preferred_sector_ids' => array_map('intval', $validated['sector_ids'] ?? []),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $registration_request->update($updateData);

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
            'phone' => $registration_request->phone,
            'password' => $registration_request->password,
            'status' => 1,
            'password_updated_at' => now(),
            'cme_ids' => $registration_request->preferred_cme_ids ?? [],
            'group_ids' => $registration_request->preferred_city_ids ?? [],
            'node_ids' => $registration_request->preferred_sector_ids ?? [],
        ];

        DB::transaction(function () use ($registration_request, $existingUser, $userData) {
            if ($existingUser) {
                if (empty($registration_request->password)) {
                    unset($userData['password']);
                }
                $existingUser->update($userData);
            } else {
                FrontendUser::create($userData);
            }

            $registration_request->update([
                'status' => 'approved',
                'rejection_reason' => null,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
        });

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
     */
    public function destroy(RegistrationRequest $registration_request)
    {
        $registration_request->delete();

        return redirect()
            ->route('admin.registration-requests.index')
            ->with('success', 'Registration request deleted.');
    }
}
