<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\EnsureIsAdmin;
use App\Http\Middleware\EnsureIsFaculty;
use App\Http\Controllers\Api\V1\ChatbotController;
use App\Http\Controllers\Api\StudentController;

/*
|--------------------------------------------------------------------------
| CampusConnect API Routes - v1
|--------------------------------------------------------------------------
*/

// Health Check (Public)
Route::get('/v1/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'CampusConnect API is running.',
        'version' => '1.0.0',
        'timestamp' => now()->toDateTimeString(),
    ], 200);
});

// Public authentication routes (no token needed)
Route::prefix('v1/auth')->group(function () {
    Route::post('/register', [\App\Http\Controllers\Api\V1\AuthController::class, 'register']);
    Route::post('/login', [\App\Http\Controllers\Api\V1\AuthController::class, 'login']);
});

// Protected Routes (Requires Authentication)
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    // Auth logout & profile
    Route::post('/auth/logout', [\App\Http\Controllers\Api\V1\AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [\App\Http\Controllers\Api\V1\AuthController::class, 'logoutAll']);
    Route::get('/auth/me', [\App\Http\Controllers\Api\V1\AuthController::class, 'me']);
    Route::put('/auth/profile', [\App\Http\Controllers\Api\V1\AuthController::class, 'updateProfile']);

    // READ-ONLY (all authenticated users)
    Route::get("/announcements", [\App\Http\Controllers\Api\V1\AnnouncementController::class, "index"]);
    Route::get("/announcements/{id}", [\App\Http\Controllers\Api\V1\AnnouncementController::class, "show"]);

    Route::get("/events", [\App\Http\Controllers\Api\V1\EventController::class, "index"]);
    Route::get("/events/{id}", [\App\Http\Controllers\Api\V1\EventController::class, "show"]);
    Route::post("/events/{event}/rsvp", [\App\Http\Controllers\Api\V1\EventController::class, "rsvp"]);

    Route::get('/schedules', [\App\Http\Controllers\Api\V1\ScheduleController::class, 'index']);
    Route::post('/chatbot', [\App\Http\Controllers\Api\V1\ChatbotController::class, 'chat']);
    Route::get('/chatbot/history', [\App\Http\Controllers\Api\V1\ChatbotController::class, 'history']);

    Route::get('/notifications', [\App\Http\Controllers\Api\V1\NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/read', [\App\Http\Controllers\Api\V1\NotificationController::class, 'markAsRead']);
    Route::delete('/notifications/{id}', [\App\Http\Controllers\Api\V1\NotificationController::class, 'destroy']);

    // ADMIN ONLY (announcements write)
    Route::middleware(EnsureIsAdmin::class)->group(function () {
        Route::post("/announcements", [\App\Http\Controllers\Api\V1\AnnouncementController::class, "store"]);
        Route::put("/announcements/{id}", [\App\Http\Controllers\Api\V1\AnnouncementController::class, "update"]);
        Route::delete("/announcements/{id}", [\App\Http\Controllers\Api\V1\AnnouncementController::class, "destroy"]);
    });

    // FACULTY OR ADMIN (events write)
    Route::middleware(EnsureIsFaculty::class)->group(function () {
        Route::post("/events", [\App\Http\Controllers\Api\V1\EventController::class, "store"]);
        Route::put("/events/{id}", [\App\Http\Controllers\Api\V1\EventController::class, "update"]);
        Route::delete("/events/{id}", [\App\Http\Controllers\Api\V1\EventController::class, "destroy"]);
    });

    Route::middleware('auth:sanctum')->group(function () {
        // Students (Module 15)
        Route::apiResource('students', StudentController::class);
    });
    
});