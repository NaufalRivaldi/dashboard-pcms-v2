<x-mail::message>
# {{ $title }}

@foreach ($reports as $report)
- {{ $report->branch->code }} - {{ $report->branch->name }}, {{ $report->period->translatedFormat('F Y') }} ({{ __('submitted on :date', ['date' => $report->submitted_at->setTimezone($timezone)->translatedFormat('j F Y')]) }})
@endforeach

@if ($remaining > 0)
{{ __('And :count more.', ['count' => $remaining]) }}

@endif
<x-mail::button :url="$url">
{{ __('Open the list') }}
</x-mail::button>
</x-mail::message>
