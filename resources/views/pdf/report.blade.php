@use('App\Enums\ReportPartType')
@use('Illuminate\Support\Number')
@php
    $locale = app()->getLocale();
    $money = fn (?string $amount): string => $amount === null ? '-' : Number::currency((float) $amount, 'IDR', $locale, precision: fmod((float) $amount, 1) === 0.0 ? 0 : 2);
    $number = fn (?int $value): string => $value === null ? '-' : Number::format($value, locale: $locale);
    $date = fn ($timestamp): string => $timestamp === null ? '-' : $timestamp->setTimezone($timezone)->translatedFormat('j F Y');
    $breakdowns = [
        __('Students per subject') => $report->subjectCounts->sortBy('subject.name')->map(fn ($count) => [$count->subject->name, $count->students_count]),
        __('Students per education level') => $report->educationCounts->sortBy('educationLevel.sort_order')->map(fn ($count) => [$count->educationLevel->name, $count->students_count]),
    ];
    $signatures = [
        [__('Submitted'), $report->submitter, $report->submitted_at],
        [__('Approved'), $report->approver, $report->approved_at],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ $report->branch->code }} {{ $report->period->translatedFormat('F Y') }}</title>
    <style>
        @page { margin: 16mm 18mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #18181b; }
        h1 { font-size: 15pt; margin: 0; }
        h2 { font-size: 10pt; margin: 14pt 0 3pt; }
        p { margin: 2pt 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3pt 0; border-bottom: 0.5pt solid #d4d4d8; vertical-align: top; }
        .muted { color: #52525b; }
        .number { text-align: right; }
        .total td { font-weight: bold; }
        .columns > tbody > tr > td { width: 48%; border: 0; padding: 0; }
        .columns > tbody > tr > td.gap { width: 4%; }
        .notice { border: 1pt solid #b45309; color: #92400e; padding: 5pt 7pt; margin-top: 8pt; }
    </style>
</head>
<body>
    <h1>{{ $report->branch->name }} ({{ $report->branch->code }})</h1>
    <p class="muted">{{ __('Monthly report') }}, {{ $report->period->translatedFormat('F Y') }}</p>

    @if ($report->approved_at === null)
        <p class="notice">{{ __('Not approved yet. The numbers can still change.') }}</p>
    @endif

    <h2>{{ __('Payments') }}</h2>
    <table>
        <tr><td>{{ __('Registration') }}</td><td class="number">{{ $money($report->registration_revenue) }}</td></tr>
        <tr><td>{{ __('Course') }}</td><td class="number">{{ $money($report->course_revenue) }}</td></tr>
        <tr class="total"><td>{{ __('Total') }}</td><td class="number">{{ $money($report->revenue()) }}</td></tr>
        <tr><td>{{ __('Royalty') }} ({{ $royaltyRate }}%)</td><td class="number">{{ $money($report->royalty()) }}</td></tr>
    </table>

    <h2>{{ __('Students') }}</h2>
    <table>
        <tr><td>{{ __('Active students') }}</td><td class="number">{{ $number($report->active_students_count) }}</td></tr>
        <tr><td>{{ ReportPartType::NewStudents->label() }}</td><td class="number">{{ $number($report->new_students_count) }}</td></tr>
        <tr><td>{{ ReportPartType::LeavingStudents->label() }}</td><td class="number">{{ $number($report->leaving_students_count) }}</td></tr>
        <tr><td>{{ ReportPartType::OnLeaveStudents->label() }}</td><td class="number">{{ $number($report->on_leave_students_count) }}</td></tr>
    </table>

    <table class="columns">
        <tr>
            @foreach ($breakdowns as $title => $rows)
                <td>
                    <h2>{{ $title }}</h2>
                    <table>
                        @forelse ($rows as [$name, $students])
                            <tr><td>{{ $name }}</td><td class="number">{{ $number($students) }}</td></tr>
                        @empty
                            <tr><td class="muted">{{ __('No students') }}</td></tr>
                        @endforelse
                    </table>

                    @if ($loop->last)
                        @foreach ($signatures as [$label, $user, $timestamp])
                            <h2>{{ $label }}</h2>
                            <p>{{ $user?->name ?? '-' }}</p>
                            <p class="muted">{{ $date($timestamp) }}</p>
                        @endforeach
                    @endif
                </td>
                @if ($loop->first)
                    <td class="gap"></td>
                @endif
            @endforeach
        </tr>
    </table>
</body>
</html>
