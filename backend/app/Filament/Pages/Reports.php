<?php

namespace App\Filament\Pages;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\ReportExportService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\Response;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowDown;

    protected static ?string $navigationLabel = 'Rapports';

    protected static ?string $title = 'Exports et rapports';

    protected string $view = 'filament.pages.reports';

    public ?string $classId = null;

    public ?string $subjectId = null;

    public ?string $from = null;

    public ?string $to = null;

    public function getClassesProperty()
    {
        return SchoolClass::query()->notArchived()->orderBy('name')->get();
    }

    public function getSubjectsProperty()
    {
        return Subject::query()->notArchived()->orderBy('name')->get();
    }

    public function exportPdf(): Response
    {
        return app(ReportExportService::class)->exportPdf(auth()->user(), [
            'class_id' => $this->classId,
            'subject_id' => $this->subjectId,
            'from' => $this->from,
            'to' => $this->to,
        ]);
    }

    public function exportXlsx(): Response
    {
        return app(ReportExportService::class)->exportXlsx(auth()->user(), [
            'class_id' => $this->classId,
            'subject_id' => $this->subjectId,
            'from' => $this->from,
            'to' => $this->to,
        ]);
    }
}
