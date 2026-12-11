
<?php

use App\Http\Controllers\Api\AiReceptionistApiController;
use App\Http\Controllers\Api\AiToolController;
use App\Http\Controllers\Api\AppointmentApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingApiController;
use App\Http\Controllers\Api\CallApiController;
use App\Http\Controllers\Api\CaseApiController;
use App\Http\Controllers\Api\CaseResearchApiController;
use App\Http\Controllers\Api\ClientApiController;
use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\FineTunerToolController;
use App\Http\Controllers\Api\FirmLawyerApiController;
use App\Http\Controllers\Api\LeadApiController;
use App\Http\Controllers\Api\ReportsApiController;
use App\Http\Controllers\Api\ScheduleAvailabilityApiController;
use App\Http\Controllers\Api\ServiceApiController;
use App\Http\Controllers\Api\SettingsApiController;
use Illuminate\Support\Facades\Route;

// Public booking (voice) — controller bootstraps firm from lawyer_id / Sanctum token.
Route::post('/appointments', [AppointmentApiController::class, 'store']);
Route::patch('/appointments/{appointment}', [AppointmentApiController::class, 'update']);
Route::post('/appointments/{appointment}/cancel', [AppointmentApiController::class, 'cancel']);

Route::get('/leads', [LeadApiController::class, 'index']);
Route::post('/leads', [LeadApiController::class, 'store']);
Route::patch('/leads/{lead}', [LeadApiController::class, 'update']);

Route::get('/calls', [CallApiController::class, 'index']);

// Mobile authentication
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/user', [AuthController::class, 'me']);
    Route::patch('/user', [AuthController::class, 'updateProfile']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/user/password', [AuthController::class, 'updatePassword']);
    Route::put('/user/password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', DashboardApiController::class);
    // Firm-scoped like the website — requires Sanctum so FirmScope resolves.
    Route::get('/services', [ServiceApiController::class, 'index']);
    Route::post('/services', [ServiceApiController::class, 'store']);
    Route::get('/services/{service}/availability', [ServiceApiController::class, 'availability']);
    Route::get('/appointments', [AppointmentApiController::class, 'index']);
    Route::patch('/appointments/{appointment}/status', [AppointmentApiController::class, 'updateStatus']);
    Route::post('/appointments/{appointment}/complete', [AppointmentApiController::class, 'complete']);
    Route::get('/clients', [ClientApiController::class, 'index']);
    Route::patch('/clients/{client}/status', [ClientApiController::class, 'updateStatus']);
    Route::get('/cases', [CaseApiController::class, 'index']);
    Route::post('/cases', [CaseApiController::class, 'store']);
    Route::get('/cases/{legal_case}', [CaseApiController::class, 'show']);
    Route::patch('/cases/{legal_case}/status', [CaseApiController::class, 'updateStatus']);
    Route::get('/firm/lawyers', [FirmLawyerApiController::class, 'index']);
    Route::post('/firm/lawyers', [FirmLawyerApiController::class, 'store']);
    Route::put('/firm/lawyers/{user}', [FirmLawyerApiController::class, 'update']);
    Route::patch('/firm/lawyers/{user}/status', [FirmLawyerApiController::class, 'updateStatus']);
    Route::get('/firm/billing', BillingApiController::class);
    Route::get('/firm/billing/plans', [BillingApiController::class, 'plans']);
    Route::post('/firm/billing/renew', [BillingApiController::class, 'renew']);
    Route::get('/schedule/availability', [ScheduleAvailabilityApiController::class, 'show']);
    Route::post('/schedule/availability', [ScheduleAvailabilityApiController::class, 'sync']);
    Route::get('/case-research/search', [CaseResearchApiController::class, 'search']);
    Route::get('/case-research/records/{caseLaw}', [CaseResearchApiController::class, 'show']);
    Route::get('/reports', ReportsApiController::class);
    Route::get('/ai-receptionist', [AiReceptionistApiController::class, 'show']);
    Route::put('/ai-receptionist', [AiReceptionistApiController::class, 'update']);
    Route::post('/ai-receptionist/sync', [AiReceptionistApiController::class, 'sync']);
    Route::get('/settings', [SettingsApiController::class, 'show']);
    Route::put('/settings', [SettingsApiController::class, 'update']);
});

// Voice gateway
Route::middleware('voice.gateway')->group(function () {
    Route::get('/ai/context', [AiToolController::class, 'context']);
    Route::post('/ai/tools/invoke', [AiToolController::class, 'invoke']);
    Route::post('/ai/calls/complete', [AiToolController::class, 'completeCall']);
    Route::post('/ai/finetuner/tools/{tool}', [FineTunerToolController::class, 'invoke']);
    Route::post('/ai/synthflow/tools/{tool}', [FineTunerToolController::class, 'invoke']);
});
