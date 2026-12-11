@extends('layouts.app')
@section('title', __('Import students'))
@section('actions')
    <a class="btn btn-ghost" href="{{ route('students.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Students') }}</a>
    <a class="btn" href="{{ route('students.import.template') }}"><x-icon name="download" size="16" />{{ __('Download the template') }} (Excel)</a>
    <a class="btn" href="{{ route('students.import.template', ['format' => 'csv']) }}"><x-icon name="download" size="16" />CSV</a>
@endsection
@section('content')
<x-card :title="__('Excel or CSV file')" icon="upload">
    <p>{{ __('Excel (.xlsx) or CSV file (separator ; or ,) with the columns:') }} <code>{{ implode(';', \App\Application\Import\StudentImportService::COLUMNS) }}</code></p>
    <p class="small muted">{{ __('Nothing is saved before you confirm: every row is checked first (required fields, class, dates, duplicates).') }}</p>
    <form method="POST" action="{{ route('students.import.analyse') }}" enctype="multipart/form-data" class="inline">@csrf
        <x-field name="file" type="file" :label="__('Excel or CSV file')" accept=".xlsx,.csv,.txt" required />
        <button class="btn btn-primary"><x-icon name="check" size="16" />{{ __('Check the file') }}</button>
    </form>
</x-card>
@if($rows !== null)
    @php($valid = collect($rows)->where('errors', [])->count())
    <x-table :title="__('Preview').': '.$valid.' '.__('valid row(s)').', '.(count($rows) - $valid).' '.__('rejected')" icon="eye">
        <x-slot:head><th>{{ __('Line') }}</th><th>{{ __('Name') }}</th><th>{{ __('Sex') }}</th><th>{{ __('Birth date') }}</th><th>{{ __('Class') }}</th><th>{{ __('Guardian') }}</th><th>{{ __('Check') }}</th></x-slot:head>
        @foreach($rows as $r)
            <tr><td>{{ $r['line'] }}</td><td>{{ $r['data']['last_name'] }} {{ $r['data']['first_name'] }}</td><td>{{ $r['data']['gender'] }}</td><td>{{ $r['data']['birth_date'] }}</td><td>{{ $r['data']['class'] }}</td><td>{{ $r['data']['guardian_name'] }}</td>
                <td>@if($r['errors'])<span class="badge badge-red">{{ implode(' ', $r['errors']) }}</span>@else<span class="badge badge-green">OK</span>@endif</td></tr>
        @endforeach
        @if($valid)
        <x-slot:footer>
            <form method="POST" action="{{ route('students.import.confirm') }}" class="inline">@csrf
                <x-select name="academic_year_id" :label="__('Enrol for')" :options="\App\Domain\Academic\Models\AcademicYear::where('status', '!=', 'closed')->pluck('name', 'id')" :value="$year->id" />
                <button class="btn btn-success"><x-icon name="upload" size="16" />{{ __('Import :n student(s)', ['n' => $valid]) }}</button>
            </form>
        </x-slot:footer>
        @endif
    </x-table>
@endif
@endsection
