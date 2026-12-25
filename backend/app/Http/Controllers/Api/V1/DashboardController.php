<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function overview(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->dashboardService->overview($request->user()),
        ]);
    }

    public function absenceRates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group_by' => ['sometimes', 'in:class,subject,student'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'class_id' => ['nullable', 'uuid'],
            'subject_id' => ['nullable', 'uuid'],
        ]);

        return response()->json([
            'data' => $this->dashboardService->absenceRates(
                $request->user(),
                $validated['group_by'] ?? 'class',
                $validated,
            ),
        ]);
    }

    public function trends(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return response()->json([
            'data' => $this->dashboardService->trends($request->user(), $validated),
        ]);
    }
}
