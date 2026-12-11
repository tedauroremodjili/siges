@php
    $logo = null;
    if ($school->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($school->logo_path)) {
        $logo = 'data:image/png;base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($school->logo_path));
    }
@endphp
<table class="head" style="margin-bottom:8px">
    <tr>
        <td style="width:70px">@if($logo)<img src="{{ $logo }}" style="max-height:60px;max-width:65px">@endif</td>
        <td>
            <h1>{{ $school->name }}</h1>
            <div class="muted">{{ $school->address }} {{ $school->city ? '· '.$school->city : '' }} {{ $school->country ? '· '.$school->country : '' }}</div>
            <div class="muted">{{ $school->phone }} {{ $school->email ? '· '.$school->email : '' }}</div>
        </td>
        <td class="right" style="width:200px"><strong>{{ $title ?? '' }}</strong><br><span class="muted">{{ __('Printed on') }} {{ now()->format('d/m/Y H:i') }}</span></td>
    </tr>
</table>
