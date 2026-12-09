<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ComplaintApiController;
use App\Http\Controllers\Api\HouseAuthController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\AppVersionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public authentication. Failed-attempt limiting is enforced inside the
// controller (5 failures -> 15 second cooldown, keyed by official number + IP)
// so successful logins never consume the resident's attempt budget.
Route::post('/house/login', [HouseAuthController::class, 'login']);

// Public registration routes (mobile self-service sign-up reuses the portal queue).
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/registration/register', [App\Http\Controllers\Api\RegistrationApiController::class, 'register']);
    Route::get('/registration/status', [App\Http\Controllers\Api\RegistrationApiController::class, 'status']);
});

// Device Management Routes (Rate limiting: max 30 requests per minute)
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/check-device', [App\Http\Controllers\Api\DeviceController::class, 'checkDevice']);
    Route::post('/register-device', [App\Http\Controllers\Api\DeviceController::class, 'registerDevice']);
    Route::post('/get-device', [App\Http\Controllers\Api\DeviceController::class, 'getDevice']);
});

// Public Metadata Routes (Rate limiting: max 60 requests per minute)
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/categories', [ComplaintApiController::class, 'categories']);
    Route::get('/categories/{category}/titles', [ComplaintApiController::class, 'getTitlesByCategory']);
    Route::get('/titles', [ComplaintApiController::class, 'titles']);
    Route::get('/priorities', [ComplaintApiController::class, 'priorities']);
    Route::get('/app/check-update', [AppVersionController::class, 'checkUpdate']);

    // Regions: CMES -> City -> Sector hierarchy for location pickers.
    Route::get('/regions', [App\Http\Controllers\Api\RegionApiController::class, 'index']);
    Route::get('/regions/cities', [App\Http\Controllers\Api\RegionApiController::class, 'cities']);
    Route::get('/regions/cities/{city}/sectors', [App\Http\Controllers\Api\RegionApiController::class, 'sectors']);
});

// Public support contact details, maintained in the admin settings page.
Route::middleware('throttle:60,1')->get(
    '/support-settings',
    [App\Http\Controllers\Api\SupportSettingsController::class, 'show'],
);

// Protected Routes (Require Token & Rate Limited: max 60 requests per minute)
Route::middleware(['manual.auth', 'throttle:60,1'])->group(function () {
    Route::post('/house/logout', [HouseAuthController::class, 'logout']);
    Route::post('/house/change-password', [HouseAuthController::class, 'changePassword']);
    Route::get('/house/profile', [HouseAuthController::class, 'profile']);
    Route::post('/house/profile', [HouseAuthController::class, 'updateProfile']);
    Route::get('/house/summary', [HouseAuthController::class, 'summary']);
    Route::get('/house/property', [HouseAuthController::class, 'property']);
    Route::post('/house/fcm-token', [HouseAuthController::class, 'updateFcmToken']);
    Route::delete('/house/fcm-token', [HouseAuthController::class, 'clearFcmToken']);

    // Complaint Management
    Route::get('/complaints', [ComplaintApiController::class, 'index']); // Status/List
});

// FIXED: Use manual auth and strict rate limiting (max 15 requests per minute for complaint submission)
Route::middleware(['manual.auth', 'throttle:15,1'])->post('/complaints/register', [ComplaintApiController::class, 'register']);

// ... (debugging routes) ...

Route::middleware(['manual.auth', 'throttle:60,1'])->group(function () {
    Route::post('/complaints/{id}/feedback', [ComplaintApiController::class, 'feedback']); // Dynamic ID in URL
    Route::post('/complaints/{id}/complete', [ComplaintApiController::class, 'markCompleted']);
    Route::post('/complaints/{id}/mark-completed', [ComplaintApiController::class, 'markCompleted']);
    Route::delete('/complaints/{id}', [ComplaintApiController::class, 'cancel']); // Withdraw until assigned
    Route::get('/complaints/{id}', [ComplaintApiController::class, 'show']); // Details

    // Attachments
    Route::post('/complaints/{id}/attachments', [ComplaintApiController::class, 'uploadAttachments']);
    Route::delete('/complaints/{id}/attachments/{attachmentId}', [ComplaintApiController::class, 'deleteAttachment']);

    // Notifications
    Route::get('/notifications', [NotificationApiController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationApiController::class, 'markAllAsRead']);
    Route::post('/notifications/{id}/read', [NotificationApiController::class, 'markAsRead']);
});
