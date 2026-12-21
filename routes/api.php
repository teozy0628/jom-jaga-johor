<?php

use App\Http\Controllers\Api\V1\Admin\AdminComplaintApiController;
use App\Http\Controllers\Api\V1\Admin\AdminDashboardApiController;
use App\Http\Controllers\Api\V1\Admin\AdminResourceApiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ChatbotApiController;
use App\Http\Controllers\Api\V1\ComplaintApiController;
use App\Http\Controllers\Api\V1\DirectoryController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Health & Directory Bootstrap
    Route::get('/health', [DirectoryController::class, 'health']);
    Route::get('/meta', [DirectoryController::class, 'meta']);
    Route::get('/attractions', [DirectoryController::class, 'attractions']);
    Route::get('/attractions/{attraction}', [DirectoryController::class, 'showAttraction']);
    Route::get('/track/{complaintNo}', [ComplaintApiController::class, 'track']);
    Route::post('/chatbot/message', [ChatbotApiController::class, 'message']);

    // Public Authentication
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);

    // Authenticated Mobile User Routes (Sanctum Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        // Complaints + AI Auto-Classify & Smart Routing
        Route::get('/complaints', [ComplaintApiController::class, 'index']);
        Route::post('/complaints/ai-analyze', [ComplaintApiController::class, 'analyzeWithAi']);
        Route::post('/complaints/check-duplicates', [ComplaintApiController::class, 'checkDuplicates']);
        Route::post('/complaints', [ComplaintApiController::class, 'store']);
        Route::post('/chatbot/report', [ChatbotApiController::class, 'submitComplaint']);
        Route::get('/complaints/{complaint}', [ComplaintApiController::class, 'show']);

        // In-App & System Push Notifications
        Route::get('/notifications', [NotificationApiController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationApiController::class, 'markAllAsRead']);
        Route::post('/notifications/{notification}/read', [NotificationApiController::class, 'markAsRead']);
        Route::post('/push-tokens', [NotificationApiController::class, 'registerPushToken']);
        Route::delete('/push-tokens', [NotificationApiController::class, 'unregisterPushToken']);

        // Administrative / Officer Mobile API
        Route::middleware('admin')->prefix('admin')->group(function () {
            Route::get('/dashboard', [AdminDashboardApiController::class, 'index']);

            Route::get('/complaints', [AdminComplaintApiController::class, 'index']);
            Route::get('/complaints/export', [AdminComplaintApiController::class, 'exportCsv']);
            Route::post('/complaints/batch-triage', [AdminComplaintApiController::class, 'batchAiTriage']);
            Route::get('/complaints/{complaint}', [AdminComplaintApiController::class, 'show']);
            Route::post('/complaints/{complaint}/assign', [AdminComplaintApiController::class, 'assignAuthority']);
            Route::post('/complaints/{complaint}/status', [AdminComplaintApiController::class, 'updateStatus']);
            Route::post('/complaints/{complaint}/ai-triage', [AdminComplaintApiController::class, 'runAiTriage']);

            Route::get('/resources', [AdminResourceApiController::class, 'index']);
            Route::post('/attractions', [AdminResourceApiController::class, 'storeAttraction']);
            Route::put('/attractions/{attraction}', [AdminResourceApiController::class, 'updateAttraction']);
            Route::delete('/attractions/{attraction}', [AdminResourceApiController::class, 'destroyAttraction']);

            Route::post('/authorities', [AdminResourceApiController::class, 'storeAuthority']);
            Route::put('/authorities/{authority}', [AdminResourceApiController::class, 'updateAuthority']);
            Route::delete('/authorities/{authority}', [AdminResourceApiController::class, 'destroyAuthority']);

            Route::post('/categories', [AdminResourceApiController::class, 'storeCategory']);
            Route::put('/categories/{category}', [AdminResourceApiController::class, 'updateCategory']);
            Route::delete('/categories/{category}', [AdminResourceApiController::class, 'destroyCategory']);
        });
    });
});
