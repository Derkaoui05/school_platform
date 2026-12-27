<?php

use App\Http\Controllers\Api\V1\AcademicYearController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CourseSessionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExportController;
use App\Http\Controllers\Api\V1\JustificationController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfessorController;
use App\Http\Controllers\Api\V1\ProgramController;
use App\Http\Controllers\Api\V1\SchoolClassController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\SubjectController;
use App\Http\Controllers\Api\V1\TeachingAssignmentController;
use App\Http\Controllers\Api\V1\TimetableSlotController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'version' => 'v1',
        'locale' => app()->getLocale(),
    ]));

    // Public auth endpoints
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/token', [AuthController::class, 'token'])->middleware('throttle:10,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    });

    // Protected endpoints
    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::prefix('auth')->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
            Route::patch('/locale', [AuthController::class, 'updateLocale']);
        });

        // Role verification probes
        Route::middleware('role:admin')->get('/admin/ping', fn () => response()->json(['data' => ['ok' => true, 'role' => 'admin']]));
        Route::middleware('role:professor,admin')->get('/professor/ping', fn () => response()->json(['data' => ['ok' => true, 'role' => auth()->user()->role->value]]));
        Route::middleware('role:student,admin')->get('/student/ping', fn () => response()->json(['data' => ['ok' => true, 'role' => auth()->user()->role->value]]));

        // Notifications (all authenticated users)
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);

        // Dashboard overview (scoped by role)
        Route::get('/dashboard/overview', [DashboardController::class, 'overview']);

        // Justifications
        Route::get('/justifications', [JustificationController::class, 'index']);
        Route::post('/justifications', [JustificationController::class, 'store']);
        Route::get('/justifications/{justification}', [JustificationController::class, 'show']);
        Route::get('/justifications/{justification}/file', [JustificationController::class, 'download']);

        // Admin-only management
        Route::middleware('role:admin')->group(function (): void {
            Route::post('/academic-years/{academicYear}/set-current', [AcademicYearController::class, 'setCurrent']);
            Route::apiResource('academic-years', AcademicYearController::class)->except(['destroy']);

            Route::post('/professors/{professor}/archive', [ProfessorController::class, 'archive']);
            Route::apiResource('professors', ProfessorController::class)->except(['destroy']);

            Route::post('/programs/{program}/archive', [ProgramController::class, 'archive']);
            Route::apiResource('programs', ProgramController::class)->except(['destroy']);

            Route::post('/subjects/{subject}/archive', [SubjectController::class, 'archive']);
            Route::apiResource('subjects', SubjectController::class)->except(['destroy']);

            Route::post('/students/import', [StudentController::class, 'import']);
            Route::post('/students', [StudentController::class, 'store']);
            Route::match(['put', 'patch'], '/students/{student}', [StudentController::class, 'update']);
            Route::post('/students/{student}/archive', [StudentController::class, 'archive']);
            Route::post('/students/{student}/transfer', [StudentController::class, 'transfer']);

            Route::post('/classes', [SchoolClassController::class, 'store']);
            Route::match(['put', 'patch'], '/classes/{schoolClass}', [SchoolClassController::class, 'update']);
            Route::post('/classes/{schoolClass}/archive', [SchoolClassController::class, 'archive']);
            Route::post('/classes/{schoolClass}/enroll', [SchoolClassController::class, 'enroll']);

            Route::post('/teaching-assignments', [TeachingAssignmentController::class, 'store']);
            Route::post('/teaching-assignments/{teachingAssignment}/archive', [TeachingAssignmentController::class, 'archive']);

            Route::post('/timetable-slots/generate-sessions', [TimetableSlotController::class, 'generateSessions']);
            Route::post('/timetable-slots', [TimetableSlotController::class, 'store']);
            Route::delete('/timetable-slots/{timetableSlot}', [TimetableSlotController::class, 'destroy']);

            Route::post('/sessions', [CourseSessionController::class, 'store']);
            Route::post('/sessions/{courseSession}/cancel', [CourseSessionController::class, 'cancel']);

            Route::post('/justifications/{justification}/review', [JustificationController::class, 'review']);

            Route::get('/settings', [SettingController::class, 'index']);
            Route::patch('/settings', [SettingController::class, 'update']);

            Route::get('/audit-logs', [AuditLogController::class, 'index']);
        });

        // Scoped admin & professor endpoints
        Route::middleware('role:admin,professor')->group(function (): void {
            Route::get('/students', [StudentController::class, 'index']);
            Route::get('/classes', [SchoolClassController::class, 'index']);
            Route::get('/classes/{schoolClass}', [SchoolClassController::class, 'show']);
            Route::get('/classes/{schoolClass}/students', [SchoolClassController::class, 'students']);
            Route::get('/classes/{schoolClass}/fiche-presence', [SchoolClassController::class, 'fichePresence']);
            Route::get('/teaching-assignments', [TeachingAssignmentController::class, 'index']);
            Route::get('/teaching-assignments/{teachingAssignment}', [TeachingAssignmentController::class, 'show']);

            Route::get('/timetable-slots', [TimetableSlotController::class, 'index']);

            Route::get('/sessions/today', [CourseSessionController::class, 'today']);
            Route::get('/sessions', [CourseSessionController::class, 'index']);
            Route::get('/sessions/{courseSession}', [CourseSessionController::class, 'show']);
            Route::get('/sessions/{courseSession}/history', [CourseSessionController::class, 'history']);

            Route::get('/sessions/{courseSession}/attendance', [AttendanceController::class, 'show']);
            Route::put('/sessions/{courseSession}/attendance', [AttendanceController::class, 'update']);

            Route::get('/dashboard/absence-rates', [DashboardController::class, 'absenceRates']);
            Route::get('/dashboard/trends', [DashboardController::class, 'trends']);
            Route::get('/exports/absences', [ExportController::class, 'absences']);
        });

        // Student profile & absences (Policy allows admin, assigned prof, or student itself)
        Route::get('/students/{student}', [StudentController::class, 'show']);
        Route::get('/students/{student}/enrollments', [StudentController::class, 'enrollments']);
        Route::get('/students/{student}/absences', [StudentController::class, 'absences']);
    });
});
