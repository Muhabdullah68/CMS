<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;

class SupportSettingsController extends Controller
{
    public const KEYS = [
        'support_phone',
        'support_email',
        'support_office',
        'support_address',
        'support_hours',
    ];

    public function show()
    {
        $data = [];

        foreach (self::KEYS as $key) {
            $data[$key] = AppSetting::value($key);
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
