<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TimetableSlot;
use App\Services\TimetableService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TimetableSlotController extends Controller
{
    public function __construct(
        private readonly TimetableService $timetableService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = TimetableSlot::query()->with([
            'teachingAssignment.professor.user',
            'teachingAssignment.subject',
            'teachingAssignment.schoolClass',
        ]);

        if ($request->user()->isProfessor() && $request->user()->professor) {
            $query->whereHas('teachingAssignment', fn ($q) => $q->where('professor_id', $request->user()->professor->id));
        }

        if ($yearId = $request->string('academic_year_id')->trim()->toString()) {
            $query->where('academic_year_id', $yearId);
        }

        if ($request->filled('day_of_week')) {
            $query->where('day_of_week', (int) $request->integer('day_of_week'));
        }

        $perPage = min(max((int) $request->integer('per_page', 30), 1), 100);

        return response()->json($query->orderBy('day_of_week')->orderBy('start_time')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'uuid', 'exists:academic_years,id'],
            'teaching_assignment_id' => ['required', 'uuid', 'exists:teaching_assignments,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'room' => ['nullable', 'string', 'max:60'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->timetableService->createSlot($validated, $request->user()),
        ], 201);
    }

    public function destroy(TimetableSlot $timetableSlot): JsonResponse
    {
        $timetableSlot->update(['is_active' => false]);

        return response()->json(['data' => $timetableSlot->refresh()]);
    }

    public function generateSessions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'academic_year_id' => ['nullable', 'uuid', 'exists:academic_years,id'],
        ]);

        $result = $this->timetableService->generateSessions(
            $validated['from'],
            $validated['to'],
            $validated['academic_year_id'] ?? null,
            $request->user(),
        );

        return response()->json(['data' => $result]);
    }
}
