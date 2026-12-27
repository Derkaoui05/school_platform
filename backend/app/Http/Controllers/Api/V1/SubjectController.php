<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Services\AcademicStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function __construct(
        private readonly AcademicStructureService $service,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Subject::query();

        if (! $request->boolean('include_archived')) {
            $query->notArchived();
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        return response()->json($query->orderBy('name')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'program_id' => ['nullable', 'uuid', 'exists:programs,id'],
            'code' => ['required', 'string', 'max:30', 'unique:subjects,code'],
            'name' => ['required', 'string', 'max:120'],
            'default_hours_per_week' => ['sometimes', 'integer', 'min:1', 'max:40'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:12'],
            'total_hours' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        return response()->json(['data' => $this->service->createSubject($validated, $request->user())], 201);
    }

    public function show(Subject $subject): JsonResponse
    {
        return response()->json(['data' => $subject]);
    }

    public function update(Request $request, Subject $subject): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:30', Rule::unique('subjects', 'code')->ignore($subject->id)],
            'name' => ['sometimes', 'string', 'max:120'],
            'default_hours_per_week' => ['sometimes', 'integer', 'min:1', 'max:40'],
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper($validated['code']);
        }

        $subject->update($validated);

        return response()->json(['data' => $subject->refresh()]);
    }

    public function archive(Subject $subject): JsonResponse
    {
        $subject->archive();

        return response()->json(['data' => $subject->refresh()]);
    }
}
