<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TeachingAssignment;
use App\Services\AcademicStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeachingAssignmentController extends Controller
{
    public function __construct(
        private readonly AcademicStructureService $service,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = TeachingAssignment::query()
            ->with(['academicYear', 'professor.user', 'subject', 'schoolClass']);

        if (! $request->boolean('include_archived')) {
            $query->notArchived();
        }

        if ($request->user()->isProfessor() && $request->user()->professor) {
            $query->where('professor_id', $request->user()->professor->id);
        }

        if ($yearId = $request->string('academic_year_id')->trim()->toString()) {
            $query->where('academic_year_id', $yearId);
        }

        if ($profId = $request->string('professor_id')->trim()->toString()) {
            $query->where('professor_id', $profId);
        }

        if ($classId = $request->string('school_class_id')->trim()->toString()) {
            $query->where('school_class_id', $classId);
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'uuid', 'exists:academic_years,id'],
            'professor_id' => ['required', 'uuid', 'exists:professors,id'],
            'subject_id' => ['required', 'uuid', 'exists:subjects,id'],
            'school_class_id' => ['required', 'uuid', 'exists:school_classes,id'],
        ]);

        return response()->json([
            'data' => $this->service->createTeachingAssignment($validated, $request->user()),
        ], 201);
    }

    public function show(TeachingAssignment $teachingAssignment): JsonResponse
    {
        return response()->json([
            'data' => $teachingAssignment->load(['academicYear', 'professor.user', 'subject', 'schoolClass']),
        ]);
    }

    public function archive(TeachingAssignment $teachingAssignment): JsonResponse
    {
        $teachingAssignment->archive();

        return response()->json([
            'data' => $teachingAssignment->refresh()->load(['academicYear', 'professor.user', 'subject', 'schoolClass']),
        ]);
    }
}
