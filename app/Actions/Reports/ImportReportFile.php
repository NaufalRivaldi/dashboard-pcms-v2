<?php

namespace App\Actions\Reports;

use App\Enums\ReportPartSource;
use App\Enums\ReportPartType;
use App\Models\MonthlyReport;
use App\Models\User;
use App\Support\Reports\Parsers\CountsParser;
use App\Support\Reports\Parsers\PartParser;
use App\Support\Reports\Parsers\PaymentsParser;
use App\Support\Reports\Parsers\StudentsParser;
use App\Support\Reports\PartData;
use App\Support\Reports\ReportFileName;
use App\Support\Reports\ReportFileReader;
use App\Support\Reports\SubjectMatcher;
use Illuminate\Http\UploadedFile;

class ImportReportFile
{
    public function __construct(
        private readonly StoreReportPart $storeReportPart,
        private readonly SubjectMatcher $subjectMatcher,
    ) {}

    /**
     * Fill a part of a report from an exported file. Nothing is stored when the file has errors.
     *
     * @return list<string> Everything that is wrong with the file.
     */
    public function handle(MonthlyReport $report, ReportPartType $type, UploadedFile $file, User $user): array
    {
        $filename = $file->getClientOriginalName();
        $errors = $this->fileNameErrors($report, $type, $filename);

        if ($errors !== []) {
            return $errors;
        }

        $parsed = $this->parserFor($type)->parse(ReportFileReader::read($file->getContent()), $report);

        if ($parsed->hasErrors()) {
            return $parsed->errors;
        }

        $this->storeReportPart->handle($report, $type, ReportPartSource::Uploaded, $user, new PartData(
            rows: $parsed->rows,
            count: $parsed->count,
            filename: $filename,
        ));

        return [];
    }

    private function parserFor(ReportPartType $type): PartParser
    {
        return match ($type) {
            ReportPartType::Payments => new PaymentsParser,
            ReportPartType::Subjects => CountsParser::forSubjects($this->subjectMatcher),
            ReportPartType::EducationLevels => CountsParser::forEducationLevels(),
            ReportPartType::NewStudents, ReportPartType::LeavingStudents, ReportPartType::OnLeaveStudents => new StudentsParser,
        };
    }

    /**
     * @return list<string>
     */
    private function fileNameErrors(MonthlyReport $report, ReportPartType $type, string $filename): array
    {
        $name = ReportFileName::parse($filename);

        if ($name === null) {
            return [__('The file name must be :example.', ['example' => $report->expectedFilename($type)])];
        }

        $errors = [];

        if ($name->label !== $type->fileLabel()) {
            $errors[] = __('This is an :label file, but this part needs :expected.', [
                'label' => $name->label,
                'expected' => $type->fileLabel(),
            ]);
        }

        if ($name->branchCode !== $report->branch->code) {
            $errors[] = __('This file is for branch :branch, but this report is for :expected.', [
                'branch' => $name->branchCode,
                'expected' => $report->branch->code,
            ]);
        }

        if (! $name->period->equalTo($report->period)) {
            $errors[] = __('This file is for :period, but this report is for :expected.', [
                'period' => $name->period->format('m-Y'),
                'expected' => $report->period->format('m-Y'),
            ]);
        }

        return $errors;
    }
}
