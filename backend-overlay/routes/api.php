<?php

use App\Http\Controllers\Api\V1\Admin\BranchController as AdminBranchController;
use App\Http\Controllers\Api\V1\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\V1\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Api\V1\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\SuperAdmin\BusinessController as SuperAdminBusinessController;
use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\QueueController;
use App\Http\Controllers\Api\V1\StaffQueueController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\ForceJson;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(ForceJson::class)->group(function () {
    Route::prefix('auth')->group(function () {
        Route::middleware('throttle:10,1')->group(function () {
            Route::post('register', [AuthController::class, 'register']);
            Route::post('login', [AuthController::class, 'login']);
            Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
            Route::post('reset-password', [AuthController::class, 'resetPassword']);
        });
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('sessions', [AuthController::class, 'sessions']);
            Route::delete('sessions/{id}', [AuthController::class, 'revokeSession']);
        });
    });

    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me', [AuthController::class, 'updateProfile']);

        Route::get('providers', [CatalogController::class, 'providers']);
        Route::get('branches', [CatalogController::class, 'branches']);
        Route::get('services', [CatalogController::class, 'services']);

        Route::get('queues', [QueueController::class, 'index']);
        Route::post('queues', [QueueController::class, 'store'])->middleware('throttle:20,1');
        Route::get('queues/{ticket}', [QueueController::class, 'show']);
        Route::post('queues/{ticket}/cancel', [QueueController::class, 'cancel']);
        Route::get('queues/{ticket}/tracking', [QueueController::class, 'tracking']);
        Route::post('queues/{ticket}/check-in', [QueueController::class, 'checkIn']);

        Route::get('appointments', [AppointmentController::class, 'index']);
        Route::post('appointments', [AppointmentController::class, 'store']);
        Route::post('appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule']);
        Route::post('appointments/{appointment}/cancel', [AppointmentController::class, 'cancel']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('devices', [NotificationController::class, 'registerDevice']);

        Route::prefix('staff')->middleware(EnsureRole::class.':staff,branch_admin,business_admin,super_admin')->group(function () {
            Route::get('queues', [StaffQueueController::class, 'index']);
            Route::get('queues/stats', [StaffQueueController::class, 'stats']);
            Route::get('checkin-code', [StaffQueueController::class, 'checkInCode']);
            Route::post('queues/next', [StaffQueueController::class, 'next']);
            Route::post('queues/{ticket}/check-in', [StaffQueueController::class, 'checkIn']);
            Route::post('queues/{ticket}/recall', [StaffQueueController::class, 'recall']);
            Route::post('queues/{ticket}/skip', [StaffQueueController::class, 'skip']);
            Route::post('queues/{ticket}/start', [StaffQueueController::class, 'start']);
            Route::post('queues/{ticket}/complete', [StaffQueueController::class, 'complete']);
        });

        Route::prefix('admin')->middleware(EnsureRole::class.':branch_admin,business_admin,super_admin')->group(function () {
            Route::get('overview', [AdminController::class, 'overview']);
            Route::get('audit-logs', [AdminController::class, 'auditLogs']);
            Route::get('reports', [AdminReportController::class, 'index']);

            Route::middleware(EnsureRole::class.':business_admin,super_admin')->group(function () {
                Route::get('branches', [AdminBranchController::class, 'index']);
                Route::put('branches/{branch}', [AdminBranchController::class, 'update']);
                Route::put('branches/{branch}/hours', [AdminBranchController::class, 'updateHours']);
                Route::get('services', [AdminServiceController::class, 'index']);
                Route::post('services', [AdminServiceController::class, 'store']);
                Route::put('services/{service}', [AdminServiceController::class, 'update']);
                Route::post('services/{service}/toggle', [AdminServiceController::class, 'toggle']);
                Route::get('staff', [AdminStaffController::class, 'index']);
                Route::post('staff', [AdminStaffController::class, 'store']);
                Route::post('staff/{user}/toggle', [AdminStaffController::class, 'toggle']);
                Route::delete('staff/{user}', [AdminStaffController::class, 'destroy']);
            });
        });

        Route::prefix('superadmin')->middleware(EnsureRole::class.':super_admin')->group(function () {
            Route::get('overview', [SuperAdminBusinessController::class, 'overview']);
            Route::get('businesses', [SuperAdminBusinessController::class, 'index']);
            Route::post('businesses', [SuperAdminBusinessController::class, 'store']);
            Route::put('businesses/{business}', [SuperAdminBusinessController::class, 'update']);
        });
    });
});
