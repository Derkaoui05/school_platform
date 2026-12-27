<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\EnrollmentService;
use App\Services\ReportExportService;
use App\Services\SchoolClassService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class SchoolClassController extends Controller
{
    public function __construct(
        private readonly SchoolClassService $schoolClassService,
        private readonly EnrollmentService $enrollmentService,
        private readonly ReportExportService $reportExportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', SchoolClass::class);

        $user = $request->user();
        $query = SchoolClass::query()
            ->with('academicYear')
            ->withCount(['enrollments as active_students_count' => fn ($q) => $q
                ->where('status', EnrollmentStatus::Active->value)
                ->whereNull('ended_at')]);

        if (! $request->boolean('include_archived')) {
            $query->notArchived();
        }

        if ($user->isProfessor() && $user->professor) {
            $query->whereHas('teachingAssignments', fn ($q) => $q
                ->notArchived()
                ->where('professor_id', $user->professor->id));
        }

        if ($yearId = $request->string('academic_year_id')->trim()->toString()) {
            $query->where('academic_year_id', $yearId);
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('level', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        return response()->json($query->orderBy('name')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', SchoolClass::class);

        $validated = $request->validate([
            'academic_year_id' => ['required', 'uuid', 'exists:academic_years,id'],
            'program_id' => ['nullable', 'uuid', 'exists:programs,id'],
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('school_classes', 'name')->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'level' => ['nullable', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $class = $this->schoolClassService->create($validated, $request->user());

        return response()->json(['data' => $class], 201);
    }

    public function show(SchoolClass $schoolClass): JsonResponse
    {
        Gate::authorize('view', $schoolClass);

        $schoolClass->load('academicYear')
            ->loadCount(['enrollments as active_students_count' => fn ($q) => $q
                ->where('status', EnrollmentStatus::Active->value)
                ->whereNull('ended_at')]);

        return response()->json(['data' => $schoolClass]);
    }

    public function update(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        Gate::authorize('update', $schoolClass);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'string',
                'max:80',
                Rule::unique('school_classes', 'name')
                    ->where('academic_year_id', $schoolClass->academic_year_id)
                    ->ignore($schoolClass->id),
            ],
            'level' => ['nullable', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $updated = $this->schoolClassService->update($schoolClass, $validated, $request->user());

        return response()->json(['data' => $updated]);
    }

    public function archive(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        Gate::authorize('archive', $schoolClass);

        $archived = $this->schoolClassService->archive($schoolClass, $request->user());

        return response()->json(['data' => $archived]);
    }

    public function students(SchoolClass $schoolClass): JsonResponse
    {
        Gate::authorize('view', $schoolClass);

        $enrollments = $schoolClass->enrollments()
            ->with('student.user')
            ->where('status', EnrollmentStatus::Active->value)
            ->whereNull('ended_at')
            ->get();

        return response()->json(['data' => $enrollments]);
    }

    public function enroll(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        Gate::authorize('update', $schoolClass);

        $validated = $request->validate([
            'student_id' => ['required', 'uuid', 'exists:students,id'],
            'started_at' => ['nullable', 'date'],
        ]);

        $student = Student::query()->findOrFail($validated['student_id']);

        $enrollment = $this->enrollmentService->enroll(
            $student,
            $schoolClass,
            $validated['started_at'] ?? null,
            $request->user(),
        );

        return response()->json(['data' => $enrollment], 201);
    }

    public function fichePresence(Request $request, SchoolClass $schoolClass): Response
    {
        Gate::authorize('view', $schoolClass);

        $validated = $request->validate([
            'module_name' => ['nullable', 'string', 'max:150'],
            'professor_name' => ['nullable', 'string', 'max:150'],
            'session_date' => ['nullable', 'string', 'max:30'],
            'time_slot' => ['nullable', 'string', 'max:50'],
            'room' => ['nullable', 'string', 'max:60'],
        ]);

        return $this->reportExportService->exportFichePresencePdf($schoolClass, $validated);
    }
}
