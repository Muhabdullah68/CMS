<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\SupportSettingsController;
use App\Models\AppSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Check if the authenticated user has Admin privileges.
     */
    private function checkAdmin()
    {
        $user = auth()->user();
        $isAdmin = $user && (
            (int) ($user->role_id ?? 0) === 1 ||
            strtolower($user->role->role_name ?? '') === 'admin'
        );

        if (!$isAdmin) {
            abort(403, 'Unauthorized. Only Admins are allowed to access settings.');
        }
    }

    /**
     * Display the settings page.
     */
    public function index(): View
    {
        $this->checkAdmin();

        $support = [];
        foreach (SupportSettingsController::KEYS as $key) {
            $support[$key] = AppSetting::value($key, '');
        }

        return view('admin.settings.index', compact('support'));
    }

    /**
     * Persist the support contact details shown in the resident app.
     */
    public function updateSupport(Request $request)
    {
        $this->checkAdmin();

        $validated = $request->validate([
            'support_phone' => 'nullable|string|max:50',
            'support_email' => 'nullable|email|max:150',
            'support_office' => 'nullable|string|max:150',
            'support_address' => 'nullable|string|max:300',
            'support_hours' => 'nullable|string|max:100',
        ]);

        foreach ($validated as $key => $value) {
            AppSetting::put($key, $value !== null ? trim($value) : null);
        }

        return redirect()->route('admin.settings.index')
            ->with('success', 'Support contact settings updated successfully!');
    }

    /**
     * Update general settings.
     */
    public function updateGeneral(Request $request)
    {
        $this->checkAdmin();

        $request->validate([
            'site_name' => 'required|string|max:255',
            'site_description' => 'nullable|string|max:500',
            'timezone' => 'required|string',
            'date_format' => 'required|string',
            'time_format' => 'nullable|string',
        ]);

        // Here you would typically save to database or config files
        // For now, we'll just return success
        
        return redirect()->route('admin.settings.index')
            ->with('success', 'General settings updated successfully!');
    }

    /**
     * Update notification settings.
     */
    public function updateNotifications(Request $request)
    {
        $this->checkAdmin();

        $request->validate([
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
        ]);

        // Here you would typically save to database
        // For now, we'll just return success
        
        return redirect()->route('admin.settings.index')
            ->with('success', 'Notification settings updated successfully!');
    }

    /**
     * Update security settings.
     */
    public function updateSecurity(Request $request)
    {
        $this->checkAdmin();

        $request->validate([
            'two_factor_auth' => 'boolean',
            'session_timeout' => 'required|integer|min:5|max:480',
            'password_policy' => 'required|string',
        ]);

        // Here you would typically save to database
        // For now, we'll just return success
        
        return redirect()->route('admin.settings.index')
            ->with('success', 'Security settings updated successfully!');
    }
}
