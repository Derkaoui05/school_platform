<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Services\AcademicStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcademicYearController extends Controller
{
    public function __construct(
        private readonly AcademicStructureService $service,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => AcademicYear::query()->orderByDesc('start_date')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:academic_years,name'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        $year = AcademicYear::query()->create($validated);

        if (! empty($validated['is_current'])) {
            $year = $this->service->setCurrentAcademicYear($year, $request->user());
        }

        return response()->json(['data' => $year], 201);
    }

    public function show(AcademicYear $academicYear): JsonResponse
    {
        return response()->json(['data' => $academicYear]);
    }

    public function update(Request $request, AcademicYear $academicYear): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:50', Rule::unique('academic_years', 'name')->ignore($academicYear->id)],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
        ]);

        $academicYear->update($validated);

        return response()->json(['data' => $academicYear->refresh()]);
    }

    public function setCurrent(Request $request, AcademicYear $academicYear): JsonResponse
    {
        return response()->json([
            'data' => $this->service->setCurrentAcademicYear($academicYear, $request->user()),
        ]);
    }
}
