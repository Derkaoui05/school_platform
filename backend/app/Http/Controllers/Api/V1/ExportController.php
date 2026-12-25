<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function __construct(
        private readonly ReportExportService $exportService,
    ) {}

    public function absences(Request $request): Response
    {
        $validated = $request->validate([
            'format' => ['sometimes', 'in:xlsx,csv,pdf,html'],
            'class_id' => ['nullable', 'uuid'],
            'subject_id' => ['nullable', 'uuid'],
            'student_id' => ['nullable', 'uuid'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $format = $validated['format'] ?? 'xlsx';

        return match ($format) {
            'csv' => $this->exportService->exportCsv($request->user(), $validated),
            'html' => $this->exportService->exportPrintableHtml($request->user(), $validated),
            'pdf' => $this->exportService->exportPdf($request->user(), $validated),
            default => $this->exportService->exportXlsx($request->user(), $validated),
        };
    }
}
