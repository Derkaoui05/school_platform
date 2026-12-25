<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use League\Csv\Reader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class StudentImportService
{
    public function __construct(
        private readonly StudentService $studentService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Import students from CSV or XLSX with row-level validation & error report.
     * Expected headers: student_code, name, email, class_name (optional), phone (optional),
     * birth_date (optional), guardian_name (optional), guardian_phone (optional), password (optional).
     */
    public function import(UploadedFile $file, ?AcademicYear $academicYear = null, ?User $actor = null): array
    {
        $year = $academicYear ?? AcademicYear::query()->where('is_current', true)->first();
        $rows = $this->parseRows($file);

        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +1 for 0-index, +1 for header row
            $normalized = $this->normalizeRow($row);

            $validator = Validator::make($normalized, [
                'student_code' => ['required', 'string', 'max:50'],
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'class_name' => ['nullable', 'string', 'max:80'],
                'phone' => ['nullable', 'string', 'max:30'],
                'birth_date' => ['nullable', 'date'],
                'guardian_name' => ['nullable', 'string', 'max:120'],
                'guardian_phone' => ['nullable', 'string', 'max:30'],
                'password' => ['nullable', 'string', 'min:8'],
            ]);

            if ($validator->fails()) {
                $skipped++;
                $errors[] = [
                    'row' => $rowNumber,
                    'student_code' => $normalized['student_code'] ?? null,
                    'email' => $normalized['email'] ?? null,
                    'messages' => $validator->errors()->all(),
                ];
                continue;
            }

            if (Student::query()->where('student_code', $normalized['student_code'])->exists()) {
                $skipped++;
                $errors[] = [
                    'row' => $rowNumber,
                    'student_code' => $normalized['student_code'],
                    'email' => $normalized['email'],
                    'messages' => [__('Le code étudiant existe déjà.')],
                ];
                continue;
            }

            if (User::query()->where('email', $normalized['email'])->exists()) {
                $skipped++;
                $errors[] = [
                    'row' => $rowNumber,
                    'student_code' => $normalized['student_code'],
                    'email' => $normalized['email'],
                    'messages' => [__('Cette adresse e-mail est déjà utilisée.')],
                ];
                continue;
            }

            $schoolClassId = null;
            if (! empty($normalized['class_name'])) {
                $classQuery = SchoolClass::query()
                    ->notArchived()
                    ->where('name', $normalized['class_name']);

                if ($year) {
                    $classQuery->where('academic_year_id', $year->id);
                }

                $schoolClass = $classQuery->first();

                if (! $schoolClass) {
                    $skipped++;
                    $errors[] = [
                        'row' => $rowNumber,
                        'student_code' => $normalized['student_code'],
                        'email' => $normalized['email'],
                        'messages' => [__('Classe introuvable : :name', ['name' => $normalized['class_name']])],
                    ];
                    continue;
                }

                $schoolClassId = $schoolClass->id;
            }

            $this->studentService->create([
                'student_code' => $normalized['student_code'],
                'name' => $normalized['name'],
                'email' => $normalized['email'],
                'phone' => $normalized['phone'] ?: null,
                'birth_date' => $normalized['birth_date'] ?: null,
                'guardian_name' => $normalized['guardian_name'] ?: null,
                'guardian_phone' => $normalized['guardian_phone'] ?: null,
                'password' => $normalized['password'] ?: 'password',
                'school_class_id' => $schoolClassId,
            ], $actor);

            $created++;
        }

        $this->auditLogService->log($actor, Student::class, 'bulk_imported', null, [
            'filename' => $file->getClientOriginalName(),
            'total_rows' => count($rows),
            'created' => $created,
            'failed' => $skipped,
        ]);

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'failed' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();

        if ($extension === 'xlsx') {
            $reader = new XlsxReader();
            $reader->open($path);
            $headers = [];
            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                    $values = array_map(
                        static fn ($cell) => is_scalar($cell->getValue()) ? trim((string) $cell->getValue()) : '',
                        $row->getCells(),
                    );

                    if ($rowIndex === 1) {
                        $headers = array_map(static fn ($h) => strtolower(trim($h)), $values);
                        continue;
                    }

                    if ($headers === [] || count(array_filter($values)) === 0) {
                        continue;
                    }

                    $rows[] = array_combine(
                        $headers,
                        array_pad($values, count($headers), ''),
                    );
                }
                break; // First sheet only
            }

            $reader->close();

            return $rows;
        }

        $csv = Reader::createFromPath($path, 'r');
        $csv->setHeaderOffset(0);

        return iterator_to_array($csv->getRecords(), false);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string|null>
     */
    private function normalizeRow(array $row): array
    {
        $lowered = [];
        foreach ($row as $key => $value) {
            $cleanKey = strtolower(trim((string) $key));
            $lowered[$cleanKey] = is_string($value) ? trim($value) : (is_scalar($value) ? (string) $value : null);
        }

        return [
            'student_code' => $lowered['student_code'] ?? $lowered['code'] ?? null,
            'name' => $lowered['name'] ?? $lowered['nom'] ?? null,
            'email' => $lowered['email'] ?? null,
            'class_name' => $lowered['class_name'] ?? $lowered['classe'] ?? null,
            'phone' => $lowered['phone'] ?? $lowered['telephone'] ?? null,
            'birth_date' => $lowered['birth_date'] ?? $lowered['date_naissance'] ?? null,
            'guardian_name' => $lowered['guardian_name'] ?? null,
            'guardian_phone' => $lowered['guardian_phone'] ?? null,
            'password' => $lowered['password'] ?? null,
        ];
    }
}
