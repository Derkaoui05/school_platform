<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\JustificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Justification;
use App\Services\JustificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JustificationController extends Controller
{
    public function __construct(
        private readonly JustificationService $justificationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Justification::query()->with(['student.user', 'reviewer:id,name,email']);

        if ($user->isStudent() && $user->student) {
            $query->where('student_id', $user->student->id);
        } elseif ($user->isProfessor() && $user->professor) {
            $query->whereHas('attendanceRecords.courseSession.teachingAssignment', fn ($q) => $q
                ->where('professor_id', $user->professor->id));
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        return response()->json($query->latest('created_at')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Justification::class);

        $student = $request->user()->student;
        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'NO_STUDENT_PROFILE',
                    'message' => __('Profil étudiant introuvable.'),
                    'details' => [],
                ],
            ], 422);
        }

        $validated = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'reason' => ['required', 'string', 'max:2000'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'attendance_record_ids' => ['nullable', 'array'],
            'attendance_record_ids.*' => ['uuid', 'exists:attendance_records,id'],
        ]);

        $justification = $this->justificationService->submit(
            $student,
            $validated['date_from'],
            $validated['date_to'],
            $validated['reason'],
            $request->file('file'),
            $validated['attendance_record_ids'] ?? null,
            $request->user(),
        );

        return response()->json(['data' => $justification], 201);
    }

    public function show(Justification $justification): JsonResponse
    {
        Gate::authorize('view', $justification);

        return response()->json([
            'data' => $justification->load([
                'student.user',
                'reviewer:id,name,email',
                'attendanceRecords.courseSession.teachingAssignment.subject',
            ]),
        ]);
    }

    public function download(Justification $justification): StreamedResponse|JsonResponse
    {
        Gate::authorize('download', $justification);

        if (! $this->justificationService->fileExists($justification)) {
            return response()->json([
                'error' => [
                    'code' => 'FILE_NOT_FOUND',
                    'message' => __('Fichier introuvable.'),
                    'details' => [],
                ],
            ], 404);
        }

        return Storage::disk('local')->download(
            $justification->file_path,
            $justification->file_original_name,
            ['Content-Type' => $justification->file_mime],
        );
    }

    public function review(Request $request, Justification $justification): JsonResponse
    {
        Gate::authorize('review', $justification);

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->justificationService->review(
            $justification,
            JustificationStatus::from($validated['status']),
            $validated['admin_comment'] ?? null,
            $request->user(),
        );

        return response()->json(['data' => $updated]);
    }
}
