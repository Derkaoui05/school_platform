<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProgramController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Program::query()->withCount(['modules', 'schoolClasses']);

        if (! $request->boolean('include_archived')) {
            $query->notArchived();
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        return response()->json($query->orderBy('name')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:programs,code'],
            'name' => ['required', 'string', 'max:150'],
            'level' => ['nullable', 'string', 'max:80'],
            'duration_years' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['code'] = strtoupper($validated['code']);

        $program = Program::query()->create($validated);

        return response()->json(['data' => $program], 201);
    }

    public function show(Program $program): JsonResponse
    {
        return response()->json([
            'data' => $program->load(['modules', 'schoolClasses']),
        ]);
    }

    public function update(Request $request, Program $program): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:30', Rule::unique('programs', 'code')->ignore($program->id)],
            'name' => ['sometimes', 'string', 'max:150'],
            'level' => ['nullable', 'string', 'max:80'],
            'duration_years' => ['sometimes', 'integer', 'min:1', 'max:6'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper($validated['code']);
        }

        $program->update($validated);

        return response()->json(['data' => $program->refresh()]);
    }

    public function archive(Program $program): JsonResponse
    {
        $program->archive();

        return response()->json(['data' => $program->refresh()]);
    }
}
