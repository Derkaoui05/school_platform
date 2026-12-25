<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CourseSession;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function show(CourseSession $courseSession): JsonResponse
    {
        Gate::authorize('view', $courseSession);

        return response()->json([
            'data' => $this->attendanceService->getSheet($courseSession),
        ]);
    }

    public function update(Request $request, CourseSession $courseSession): JsonResponse
    {
        Gate::authorize('view', $courseSession);

        $validated = $request->validate([
            'submit' => ['sometimes', 'boolean'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'uuid', 'exists:students,id'],
            'records.*.status' => ['required', 'in:present,absent,late'],
            'records.*.late_minutes' => ['nullable', 'integer', 'min:1', 'max:240'],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $sheet = $this->attendanceService->saveSheet(
            $courseSession,
            $validated['records'],
            (bool) ($validated['submit'] ?? true),
            $request->user(),
        );

        return response()->json(['data' => $sheet]);
    }
}
