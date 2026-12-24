<x-mail::message>
# {{ $title }}

{{ __('Branch') }}: {{ $branch->name }} ({{ $branch->code }})<br>
{{ __('Month') }}: {{ $month }}<br>
{{ __('By') }}: {{ $actor }}

@if ($note !== null)
**{{ __('Note') }}:**

{{ $note }}

@endif
@if ($isDraft)
{{ __('The report is a draft again. Correct it and submit it once more.') }}

@endif
<x-mail::button :url="$url">
{{ __('Open report') }}
</x-mail::button>
</x-mail::message>
