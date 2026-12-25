<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CourseSession;
use App\Services\CourseSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseSessionController extends Controller
{
    public function __construct(
        private readonly CourseSessionService $courseSessionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', CourseSession::class);

        $query = CourseSession::query()->with([
            'teachingAssignment.professor.user',
            'teachingAssignment.subject',
            'teachingAssignment.schoolClass',
        ]);

        if ($request->user()->isProfessor() && $request->user()->professor) {
            $query->whereHas('teachingAssignment', fn ($q) => $q->where('professor_id', $request->user()->professor->id));
        }

        if ($request->filled('date')) {
            $query->whereDate('session_date', $request->string('date'));
        }
        if ($request->filled('from')) {
            $query->whereDate('session_date', '>=', $request->string('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('session_date', '<=', $request->string('to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('class_id')) {
            $query->whereHas('teachingAssignment', fn ($q) => $q->where('school_class_id', $request->string('class_id')));
        }
        if ($request->filled('subject_id')) {
            $query->whereHas('teachingAssignment', fn ($q) => $q->where('subject_id', $request->string('subject_id')));
        }

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);

        return response()->json($query->orderByDesc('session_date')->orderBy('start_time')->paginate($perPage));
    }

    public function today(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', CourseSession::class);

        $query = CourseSession::query()
            ->with([
                'teachingAssignment.professor.user',
                'teachingAssignment.subject',
                'teachingAssignment.schoolClass',
            ])
            ->whereDate('session_date', now()->toDateString())
            ->orderBy('start_time');

        if ($request->user()->isProfessor() && $request->user()->professor) {
            $query->whereHas('teachingAssignment', fn ($q) => $q->where('professor_id', $request->user()->professor->id));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', CourseSession::class);

        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'uuid', 'exists:teaching_assignments,id'],
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'room' => ['nullable', 'string', 'max:60'],
        ]);

        return response()->json([
            'data' => $this->courseSessionService->createMakeupSession($validated, $request->user()),
        ], 201);
    }

    public function show(CourseSession $courseSession): JsonResponse
    {
        Gate::authorize('view', $courseSession);

        return response()->json([
            'data' => $courseSession->load([
                'teachingAssignment.professor.user',
                'teachingAssignment.subject',
                'teachingAssignment.schoolClass',
            ]),
        ]);
    }

    public function cancel(Request $request, CourseSession $courseSession): JsonResponse
    {
        Gate::authorize('cancel', $courseSession);

        $validated = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json([
            'data' => $this->courseSessionService->cancel(
                $courseSession,
                $validated['cancel_reason'] ?? null,
                $request->user(),
            ),
        ]);
    }

    public function history(CourseSession $courseSession): JsonResponse
    {
        Gate::authorize('view', $courseSession);

        $recordIds = $courseSession->attendanceRecords()->pluck('id')->all();

        $logs = AuditLog::query()
            ->with('user:id,name,email,role')
            ->where(function ($q) use ($courseSession, $recordIds): void {
                $q->where(function ($sq) use ($courseSession): void {
                    $sq->where('auditable_type', $courseSession->getMorphClass())
                        ->where('auditable_id', $courseSession->id);
                });

                if ($recordIds !== []) {
                    $q->orWhere(function ($rq) use ($recordIds): void {
                        $rq->whereIn('auditable_id', $recordIds);
                    });
                }
            })
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['data' => $logs]);
    }
}
