<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Professor;
use App\Services\AcademicStructureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfessorController extends Controller
{
    public function __construct(
        private readonly AcademicStructureService $service,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Professor::query()->with('user');

        if (! $request->boolean('include_archived')) {
            $query->notArchived();
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('employee_code', 'like', "%{$search}%")
                    ->orWhere('specialty', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($uq) => $uq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        return response()->json($query->orderBy('employee_code')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:50', 'unique:professors,employee_code'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'birth_date' => ['nullable', 'date'],
            'cin' => ['nullable', 'string', 'max:30', 'unique:users,cin'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'locale' => ['nullable', 'in:fr,en,ar'],
        ]);

        return response()->json(['data' => $this->service->createProfessor($validated, $request->user())], 201);
    }

    public function show(Professor $professor): JsonResponse
    {
        return response()->json(['data' => $professor->load(['user', 'teachingAssignments.subject', 'teachingAssignments.schoolClass'])]);
    }

    public function update(Request $request, Professor $professor): JsonResponse
    {
        $validated = $request->validate([
            'employee_code' => ['sometimes', 'string', 'max:50', Rule::unique('professors', 'employee_code')->ignore($professor->id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($professor->user_id)],
            'birth_date' => ['nullable', 'date'],
            'cin' => ['nullable', 'string', 'max:30', Rule::unique('users', 'cin')->ignore($professor->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'locale' => ['sometimes', 'in:fr,en,ar'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json(['data' => $this->service->updateProfessor($professor, $validated, $request->user())]);
    }

    public function archive(Request $request, Professor $professor): JsonResponse
    {
        return response()->json(['data' => $this->service->archiveProfessor($professor, $request->user())]);
    }
}
