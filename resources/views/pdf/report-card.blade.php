<html><head>@include('pdf._head')</head><body>
@foreach($cards as $card)
    @php($snap = $card->snapshot)
    @include('pdf._header', ['title' => __('Report card'), 'school' => $school])
    <table class="noborder" style="margin-bottom:6px">
        <tr><td><strong>{{ __('Student') }}:</strong> {{ $card->student->full_name }}</td><td><strong>{{ __('Matricule') }}:</strong> {{ $card->student->matricule }}</td><td><strong>{{ __('Class') }}:</strong> {{ $card->schoolClass->name }}</td></tr>
        <tr><td><strong>{{ __('Academic year') }}:</strong> {{ $card->academicYear->name }}</td><td><strong>{{ __('Period') }}:</strong> {{ $card->period?->name ?? __('Annual') }}</td><td><strong>{{ __('Born on') }}:</strong> {{ $card->student->birth_date?->format('d/m/Y') }}</td></tr>
    </table>
    <table>
        <tr><th>{{ __('Subject') }}</th><th>{{ __('Teacher') }}</th>
            @php($cats = collect($card->details)->flatMap(fn ($d) => array_keys($d->category_averages ?? []))->unique()->values())
            @foreach($cats as $c)<th>{{ $c }}</th>@endforeach
            <th>{{ __('Average') }}</th><th>{{ __('Coef.') }}</th><th>{{ __('Points') }}</th><th>{{ __('Rank') }}</th><th>{{ __('Appreciation') }}</th></tr>
        @foreach($card->details as $d)
            <tr><td>{{ $d->subject_name }}</td><td class="muted">{{ $d->teacher_name }}</td>
                @foreach($cats as $c)<td class="center">{{ avg_fmt($d->category_averages[$c] ?? null) }}</td>@endforeach
                <td class="center"><strong>{{ avg_fmt($d->average) }}</strong></td><td class="center">{{ $d->coefficient + 0 }}</td><td class="center">{{ avg_fmt($d->weighted_points) }}</td>
                <td class="center">{{ $d->rank }}</td><td>{{ $d->appreciation && \Illuminate\Support\Facades\Lang::has('enums.appreciation.'.$d->appreciation) ? __('enums.appreciation.'.$d->appreciation) : $d->appreciation }}</td></tr>
        @endforeach
        <tr><th colspan="{{ 2 + $cats->count() }}" class="right">{{ __('Totals') }}</th><th></th><th>{{ $snap['coefficients'] ?? '' }}</th><th>{{ avg_fmt($snap['points'] ?? null) }}</th><th colspan="2"></th></tr>
    </table>
    <table style="margin-top:8px">
        <tr><td><strong>{{ __('General average') }}:</strong> {{ avg_fmt($card->general_average) }} / {{ $snap['scale'] ?? '' }}</td>
            <td><strong>{{ __('Rank') }}:</strong> {{ $card->rank ?? '—' }} / {{ $card->class_size }}</td>
            <td><strong>{{ __('Class average') }}:</strong> {{ avg_fmt($card->class_average) }}</td>
            <td><strong>{{ __('Best / lowest') }}:</strong> {{ avg_fmt($card->best_average) }} / {{ avg_fmt($card->lowest_average) }}</td></tr>
        <tr><td colspan="2"><strong>{{ __('Appreciation') }}:</strong> {{ $card->appreciation && \Illuminate\Support\Facades\Lang::has('enums.appreciation.'.$card->appreciation) ? __('enums.appreciation.'.$card->appreciation) : $card->appreciation }}</td>
            <td colspan="2"><strong>{{ __('Decision') }}:</strong> {{ $card->decision ? (\Illuminate\Support\Facades\Lang::has('enums.decision.'.$card->decision) ? __('enums.decision.'.$card->decision) : $card->decision) : '' }}</td></tr>
    </table>
    @if(!empty($snap['units']))
    <table style="margin-top:8px">
        <tr><th>{{ __('Teaching unit') }}</th><th>{{ __('ECTS credits') }}</th><th>{{ __('Average') }}</th><th>{{ __('Result') }}</th><th>{{ __('Credits earned') }}</th></tr>
        @foreach($snap['units'] as $u)
            <tr><td>{{ $u['code'] }} — {{ $u['name'] }}</td><td class="center">{{ $u['credits'] + 0 }}</td><td class="center">{{ avg_fmt($u['average'] ?? null) }}</td>
                <td class="center">{{ isset($u['result']) ? __('enums.ue_result.'.$u['result']) : '' }}</td><td class="center">{{ ($u['credits_earned'] ?? 0) + 0 }}</td></tr>
        @endforeach
        <tr><th colspan="4" class="right">{{ __('Credits earned') }}</th><th>{{ ($snap['credits_earned'] ?? 0) + 0 }} / {{ ($snap['credits_total'] ?? 0) + 0 }}</th></tr>
    </table>
    @endif
    <table style="margin-top:22px" class="noborder">
        <tr><td class="center"><strong>{{ __('Main teacher') }}</strong><br>{{ $card->schoolClass->mainTeacher?->full_name }}<br><br><br>________________</td>
            <td class="center"><strong>{{ __('Parent / Guardian') }}</strong><br><br><br><br>________________</td>
            <td class="center"><strong>{{ __('Head of school') }}</strong><br><br><br><br>________________</td></tr>
    </table>
    <p class="muted" style="margin-top:10px;font-size:8px">{{ __('Status') }}: {{ __('enums.status.'.$card->status) }} · v{{ $card->version }} · {{ __('Generated on') }} {{ \Carbon\Carbon::parse($snap['generated_at'])->format('d/m/Y H:i') }}</p>
    @if(! $loop->last)<div class="page-break"></div>@endif
@endforeach
</body></html>
