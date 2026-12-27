<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\EnrollmentService;
use App\Services\StudentImportService;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentService $studentService,
        private readonly EnrollmentService $enrollmentService,
        private readonly StudentImportService $studentImportService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Student::class);

        $user = $request->user();
        $query = Student::query()
            ->with(['user', 'activeEnrollment.schoolClass']);

        if (! $request->boolean('include_archived')) {
            $query->notArchived();
        }

        if ($user->isProfessor() && $user->professor) {
            $classIds = $user->professor->teachingAssignments()
                ->notArchived()
                ->pluck('school_class_id');

            $query->whereHas('enrollments', fn ($q) => $q->whereIn('school_class_id', $classIds));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('student_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($classId = $request->string('class_id')->trim()->toString()) {
            $query->whereHas('activeEnrollment', fn ($q) => $q->where('school_class_id', $classId));
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        $students = $query->orderBy('student_code')->paginate($perPage);

        return response()->json($students);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Student::class);

        $validated = $request->validate([
            'student_code' => ['required', 'string', 'max:50', 'unique:students,student_code'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'birth_date' => ['nullable', 'date'],
            'cin' => ['nullable', 'string', 'max:30', 'unique:users,cin'],
            'phone' => ['nullable', 'string', 'max:30'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'school_class_id' => ['nullable', 'uuid', 'exists:school_classes,id'],
            'started_at' => ['nullable', 'date'],
            'locale' => ['nullable', 'in:fr,en,ar'],
        ]);

        $student = $this->studentService->create($validated, $request->user());

        return response()->json(['data' => $student], 201);
    }

    public function show(Student $student): JsonResponse
    {
        Gate::authorize('view', $student);

        $student->load([
            'user',
            'activeEnrollment.schoolClass',
            'enrollments' => fn ($q) => $q->with('schoolClass')->orderByDesc('started_at'),
        ]);

        return response()->json(['data' => $student]);
    }

    public function update(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('update', $student);

        $validated = $request->validate([
            'student_code' => ['sometimes', 'string', 'max:50', Rule::unique('students', 'student_code')->ignore($student->id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'birth_date' => ['nullable', 'date'],
            'cin' => ['nullable', 'string', 'max:30', Rule::unique('users', 'cin')->ignore($student->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'locale' => ['sometimes', 'in:fr,en,ar'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $updated = $this->studentService->update($student, $validated, $request->user());

        return response()->json(['data' => $updated]);
    }

    public function archive(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('archive', $student);

        $archived = $this->studentService->archive($student, $request->user());

        return response()->json(['data' => $archived]);
    }

    public function enrollments(Student $student): JsonResponse
    {
        Gate::authorize('view', $student);

        $enrollments = $student->enrollments()
            ->with(['schoolClass', 'academicYear'])
            ->orderByDesc('started_at')
            ->get();

        return response()->json(['data' => $enrollments]);
    }

    public function transfer(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('update', $student);

        $validated = $request->validate([
            'school_class_id' => ['required', 'uuid', 'exists:school_classes,id'],
            'effective_date' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $targetClass = SchoolClass::query()->findOrFail($validated['school_class_id']);

        $enrollment = $this->enrollmentService->transfer(
            $student,
            $targetClass,
            $validated['effective_date'] ?? null,
            $validated['reason'] ?? null,
            $request->user(),
        );

        return response()->json(['data' => $enrollment]);
    }

    public function absences(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('view', $student);

        $query = $student->attendanceRecords()
            ->with(['courseSession.teachingAssignment.subject', 'courseSession.teachingAssignment.schoolClass'])
            ->whereIn('status', ['absent', 'late']);

        if ($request->filled('from')) {
            $query->whereHas('courseSession', fn ($q) => $q->whereDate('session_date', '>=', $request->string('from')));
        }

        if ($request->filled('to')) {
            $query->whereHas('courseSession', fn ($q) => $q->whereDate('session_date', '<=', $request->string('to')));
        }

        if ($request->boolean('unjustified_only')) {
            $query->where('is_justified', false);
        }

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        return response()->json($query->latest('created_at')->paginate($perPage));
    }

    public function import(Request $request): JsonResponse
    {
        Gate::authorize('create', Student::class);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
            'academic_year_id' => ['nullable', 'uuid', 'exists:academic_years,id'],
        ]);

        $year = ! empty($validated['academic_year_id'])
            ? AcademicYear::query()->findOrFail($validated['academic_year_id'])
            : null;

        $report = $this->studentImportService->import(
            $request->file('file'),
            $year,
            $request->user(),
        );

        return response()->json(['data' => $report]);
    }
}
