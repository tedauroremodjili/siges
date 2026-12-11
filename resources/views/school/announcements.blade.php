@extends('layouts.app')
@section('title', __('Announcements'))
@section('content')
@can('announcements.manage')
<details class="card" @if($errors->any()) open @endif><summary><x-icon name="plus" size="16" /> {{ __('New announcement') }}</summary>
    <form method="POST" action="{{ route('announcements.store') }}">@csrf
        <x-field name="title" :label="__('Title')" required />
        <x-field name="body" type="textarea" :label="__('Message')" required />
        <div class="form-grid">
            <x-select name="source_locale" :label="__('Written in')" :options="config('siges.locales')" :value="app()->getLocale()" />
            <x-select name="audience" :label="__('Audience')" :options="collect(\App\Domain\Localization\Models\Announcement::AUDIENCES)->mapWithKeys(fn ($a) => [$a => __('enums.audience.'.$a)])" />
        </div>
        <x-form-actions :label="__('Publish')" />
    </form>
</details>
@endcan
@forelse($announcements as $a)
    <x-card :title="$a->localized('title', app()->getLocale())" icon="megaphone">
        @can('announcements.manage')
        <x-slot:actions><form method="POST" action="{{ route('announcements.destroy', $a) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" />{{ __('Delete') }}</button></form></x-slot:actions>
        @endcan
        <p class="muted small">{{ $a->published_at?->format('d/m/Y H:i') }} · {{ $a->author?->name }} · {{ __('enums.audience.'.$a->audience) }} · {{ __('Original language') }}: {{ strtoupper($a->source_locale) }}</p>
        <p style="white-space:pre-line">{{ $a->localized('body', app()->getLocale()) }}</p>
        @if(app()->getLocale() !== $a->source_locale)
            <details><summary class="small">{{ __('Show original text') }}</summary><p style="white-space:pre-line"><strong>{{ $a->title }}</strong><br>{{ $a->body }}</p></details>
        @endif
        @can('translations.manage')
            <details><summary class="small">{{ __('Translations') }} ({{ $a->translations->count() }})</summary>
                <div class="stack">
                <div class="table-wrap"><table>
                    <thead><tr><th>{{ __('Language') }}</th><th>{{ __('Field') }}</th><th>{{ __('Text') }}</th><th>{{ __('Type') }}</th><th>{{ __('Revision') }}</th><th class="actions-col">{{ __('Actions') }}</th></tr></thead>
                    <tbody>
                    @foreach($a->translations->sortByDesc('id') as $t)
                        <tr @unless($t->is_current) class="muted" @endunless><td>{{ strtoupper($t->source_locale) }} → {{ strtoupper($t->target_locale) }}</td><td>{{ $t->field }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($t->translated_text, 120) }}</td>
                            <td>{{ $t->is_machine ? __('automatic') : __('manual') }} · {{ $t->translator?->name }}</td><td>{{ $t->revision }} @unless($t->is_current)({{ __('old') }})@endunless</td>
                            <x-row-actions>@if($t->is_validated)<span class="badge badge-green">{{ __('validated') }}</span>@elseif($t->is_current)<form method="POST" action="{{ route('translations.validate', $t) }}">@csrf<button class="btn btn-sm"><x-icon name="check" size="14" />{{ __('Validate') }}</button></form>@endif</x-row-actions></tr>
                    @endforeach
                    </tbody>
                </table></div>
                <form method="POST" action="{{ route('announcements.translate', $a) }}">@csrf
                    <x-select name="target_locale" :label="__('Translate into')" :options="collect(config('siges.locales'))->except($a->source_locale)" />
                    <x-field name="title" :label="__('Title (leave empty for automatic translation)')" />
                    <x-field name="body" type="textarea" :label="__('Message (leave empty for automatic translation)')" />
                    @unless($machine)<p class="small muted">{{ __('No automatic translation provider is configured: enter the translation manually.') }}</p>@endunless
                    <button class="btn btn-primary"><x-icon name="save" size="16" />{{ __('Save translation') }}</button>
                </form>
                </div>
            </details>
        @endcan
    </x-card>
@empty
    <x-card><div class="empty"><x-icon name="megaphone" size="28" /><span>{{ __('No announcement.') }}</span></div></x-card>
@endforelse
{{ $announcements->links() }}
@endsection
