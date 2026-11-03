<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Cme;
use App\Models\FrontendUser;
use App\Models\LoginHistory;
use App\Models\RegistrationRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return redirect()->route('frontend.home');
    }

    public function showRegister()
    {
        $cmes = Cme::where('status', 1)
            ->with(['cities' => function ($q) {
                $q->where('status', 1)->orderBy('name')->with(['sectors' => function ($s) {
                    $s->where('status', 1)->orderBy('name');
                }]);
            }])
            ->orderBy('name')
            ->get();

        return view('frontend.auth.register', compact('cmes'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'min:11', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'cme_id' => ['nullable', 'exists:cmes,id'],
            'city_id' => ['nullable', 'exists:cities,id'],
            'sector_ids' => ['nullable', 'array'],
            'sector_ids.*' => ['exists:sectors,id'],
        ]);

        $usernameTaken = FrontendUser::where('username', $validated['username'])->exists()
            || User::where('username', $validated['username'])->exists();

        if ($usernameTaken) {
            return back()->withErrors(['username' => 'This username is already in use.'])->withInput();
        }

        $emailTaken = FrontendUser::where('email', $validated['email'])->exists()
            || User::where('email', $validated['email'])->exists();

        if ($emailTaken) {
            return back()->withErrors(['email' => 'This email is already registered.'])->withInput();
        }

        $pendingExists = RegistrationRequest::where('status', 'pending')
            ->where(function ($q) use ($validated) {
                $q->where('username', $validated['username'])
                    ->orWhere('email', $validated['email']);
            })->exists();

        if ($pendingExists) {
            return back()->withErrors(['username' => 'You already have a registration request pending approval.'])->withInput();
        }

        $registration = RegistrationRequest::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'preferred_cme_ids' => !empty($validated['cme_id']) ? [(int) $validated['cme_id']] : [],
            'preferred_city_ids' => !empty($validated['city_id']) ? [(int) $validated['city_id']] : [],
            'preferred_sector_ids' => array_map('intval', $validated['sector_ids'] ?? []),
            'status' => 'pending',
        ]);

        return redirect()->route('frontend.register.success')
            ->with('registration_username', $registration->username);
    }

    public function showRegisterSuccess()
    {
        if (!session()->has('registration_username')) {
            return redirect()->route('frontend.register');
        }

        return view('frontend.auth.register-success', [
            'username' => session('registration_username'),
        ]);
    }

    public function showRegistrationStatus(Request $request)
    {
        $lookup = trim((string) $request->query('lookup'));
        $status = null;
        $reason = null;
        $submittedAt = null;

        if ($lookup !== '') {
            $registration = RegistrationRequest::where('username', $lookup)
                ->orWhere('email', $lookup)
                ->latest()
                ->first();

            if ($registration) {
                $status = $registration->status;
                $reason = $registration->rejection_reason;
                $submittedAt = $registration->created_at;
            } else {
                $status = 'not_found';
            }
        }

        return view('frontend.auth.registration-status', compact('status', 'reason', 'submittedAt', 'lookup'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required'],
        ]);

        if (Auth::guard('frontend')->attempt($credentials, false)) {
            $user = Auth::guard('frontend')->user();

            if ($user->status !== 1) {
                Auth::guard('frontend')->logout();

                return back()->withErrors([
                    'username' => 'Your account has been deactivated. Please contact the administrator.',
                ])->onlyInput('username');
            }

            $request->session()->regenerate();

            LoginHistory::create([
                'user_id' => $user->id,
                'user_type' => get_class($user),
                'username' => $user->username,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'source' => 'web',
            ]);

            return redirect()->route('frontend.dashboard');
        }

        $pending = RegistrationRequest::where('username', $credentials['username'])
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($pending) {
            return back()->withErrors([
                'username' => 'Your registration is pending approval. You will receive a response within 1-3 days.',
            ])->onlyInput('username');
        }

        $rejected = RegistrationRequest::where('username', $credentials['username'])
            ->where('status', 'rejected')
            ->latest()
            ->first();

        if ($rejected) {
            $message = 'Your registration request was rejected.';
            if ($rejected->rejection_reason) {
                $message .= ' Reason: ' . $rejected->rejection_reason;
            }

            return back()->withErrors(['username' => $message])->onlyInput('username');
        }

        return back()->withErrors([
            'username' => 'Invalid credentials.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::guard('frontend')->logout();

        if (!Auth::guard('web')->check()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('frontend.home');
    }

    public function showForgotPassword()
    {
        return view('frontend.auth.forgot-password');
    }
}
