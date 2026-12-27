<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\AttendanceRecord;
use App\Models\SchoolClass;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function queryRecords(User $user, array $filters): Collection
    {
        $query = AttendanceRecord::query()
            ->with([
                'student.user',
                'courseSession.teachingAssignment.schoolClass',
                'courseSession.teachingAssignment.subject',
                'courseSession.teachingAssignment.professor.user',
            ])
            ->whereIn('status', ['absent', 'late']);

        if ($user->isProfessor() && $user->professor) {
            $query->whereHas('courseSession.teachingAssignment', fn ($q) => $q->where('professor_id', $user->professor->id));
        }

        if (! empty($filters['class_id'])) {
            $query->whereHas('courseSession.teachingAssignment', fn ($q) => $q->where('school_class_id', $filters['class_id']));
        }
        if (! empty($filters['subject_id'])) {
            $query->whereHas('courseSession.teachingAssignment', fn ($q) => $q->where('subject_id', $filters['subject_id']));
        }
        if (! empty($filters['student_id'])) {
            $query->where('student_id', $filters['student_id']);
        }
        if (! empty($filters['from'])) {
            $query->whereHas('courseSession', fn ($q) => $q->whereDate('session_date', '>=', $filters['from']));
        }
        if (! empty($filters['to'])) {
            $query->whereHas('courseSession', fn ($q) => $q->whereDate('session_date', '<=', $filters['to']));
        }

        return $query->orderByDesc('created_at')->get();
    }

    public function exportXlsx(User $user, array $filters): StreamedResponse
    {
        $records = $this->queryRecords($user, $filters);
        $filename = 'absences-report-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($records): void {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues([
                'Date',
                'Code Étudiant',
                'Nom Étudiant',
                'Classe',
                'Matière',
                'Professeur',
                'Statut',
                'Retard (min)',
                'Durée séance (h)',
                'Justifié',
            ]));

            foreach ($records as $record) {
                $session = $record->courseSession;
                $assignment = $session?->teachingAssignment;

                $writer->addRow(Row::fromValues([
                    $session?->session_date?->toDateString() ?? '',
                    $record->student?->student_code ?? '',
                    $record->student?->user?->name ?? '',
                    $assignment?->schoolClass?->name ?? '',
                    $assignment?->subject?->name ?? '',
                    $assignment?->professor?->user?->name ?? '',
                    $record->status->value,
                    $record->late_minutes ?? '',
                    $session ? round($session->duration_minutes / 60, 2) : 0,
                    $record->is_justified ? 'Oui' : 'Non',
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportCsv(User $user, array $filters): StreamedResponse
    {
        $records = $this->queryRecords($user, $filters);
        $filename = 'absences-report-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($records): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Date',
                'Code Étudiant',
                'Nom Étudiant',
                'Classe',
                'Matière',
                'Professeur',
                'Statut',
                'Retard (min)',
                'Durée séance (h)',
                'Justifié',
            ]);

            foreach ($records as $record) {
                $session = $record->courseSession;
                $assignment = $session?->teachingAssignment;

                fputcsv($out, [
                    $session?->session_date?->toDateString() ?? '',
                    $record->student?->student_code ?? '',
                    $record->student?->user?->name ?? '',
                    $assignment?->schoolClass?->name ?? '',
                    $assignment?->subject?->name ?? '',
                    $assignment?->professor?->user?->name ?? '',
                    $record->status->value,
                    $record->late_minutes ?? '',
                    $session ? round($session->duration_minutes / 60, 2) : 0,
                    $record->is_justified ? 'Oui' : 'Non',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportFichePresencePdf(SchoolClass $schoolClass, array $meta = []): Response
    {
        $schoolClass->loadMissing(['academicYear', 'program']);

        $enrollments = $schoolClass->enrollments()
            ->with('student.user')
            ->where('status', EnrollmentStatus::Active->value)
            ->whereNull('ended_at')
            ->get()
            ->filter(fn ($enrollment) => $enrollment->student && ! $enrollment->student->isArchived())
            ->sortBy(fn ($enrollment) => $enrollment->student->user?->name ?? '')
            ->values();

        $filename = 'fiche-presence-'.str()->slug($schoolClass->name).'-'.now()->format('Y-m-d').'.pdf';

        $pdf = Pdf::loadView('exports.fiche-presence-pdf', [
            'schoolClass' => $schoolClass,
            'enrollments' => $enrollments,
            'moduleName' => $meta['module_name'] ?? null,
            'professorName' => $meta['professor_name'] ?? null,
            'sessionDate' => $meta['session_date'] ?? null,
            'timeSlot' => $meta['time_slot'] ?? null,
            'room' => $meta['room'] ?? null,
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    public function exportPdf(User $user, array $filters): Response
    {
        $records = $this->queryRecords($user, $filters);
        $filename = 'absences-report-'.now()->format('Y-m-d').'.pdf';

        $pdf = Pdf::loadView('exports.absences-pdf', [
            'records' => $records,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    public function exportPrintableHtml(User $user, array $filters): Response
    {
        $records = $this->queryRecords($user, $filters);
        $rowsHtml = '';

        foreach ($records as $record) {
            $session = $record->courseSession;
            $assignment = $session?->teachingAssignment;

            $rowsHtml .= sprintf(
                '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                e($session?->session_date?->toDateString() ?? ''),
                e($record->student?->student_code ?? ''),
                e($record->student?->user?->name ?? ''),
                e($assignment?->schoolClass?->name ?? ''),
                e($assignment?->subject?->name ?? ''),
                e($record->status->label()),
                $record->is_justified ? 'Oui' : 'Non',
            );
        }

        $html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Rapport des absences</title>'
            .'<style>body{font-family:Arial,sans-serif;padding:24px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left;font-size:12px}th{background:#f1f5f9}</style>'
            .'</head><body><h1>Rapport des absences</h1><p>Généré le '.e(now()->format('d/m/Y H:i')).'</p>'
            .'<table><thead><tr><th>Date</th><th>Code</th><th>Étudiant</th><th>Classe</th><th>Matière</th><th>Statut</th><th>Justifié</th></tr></thead>'
            .'<tbody>'.$rowsHtml.'</tbody></table></body></html>';

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
