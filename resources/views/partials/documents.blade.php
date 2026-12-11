<div class="stack">
<div class="table-wrap"><table>
    <tbody>
    @forelse($owner->documents as $d)
        <tr><td>@can('documents.manage')<a href="{{ route('documents.download', $d) }}">{{ $d->title }}</a>@else{{ $d->title }}@endcan <span class="muted small">v{{ $d->version }}</span></td>
            <td><span class="badge badge-gray">{{ __('enums.doc_category.'.$d->category) }}</span></td>
            <td class="small muted">{{ $d->created_at->format('d/m/Y') }} · {{ $d->uploader?->name }} · {{ number_format($d->size / 1024, 0) }} KB</td>
            <x-row-actions>@can('documents.manage')<a class="btn btn-sm" href="{{ route('documents.download', $d) }}" title="{{ __('Download') }}"><x-icon name="download" size="14" /></a>
                <form method="POST" action="{{ route('documents.destroy', $d) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" /></button></form>@endcan</x-row-actions></tr>
    @empty <x-empty :colspan="4" :message="__('No document.')" icon="file" /> @endforelse
    </tbody>
</table></div>
@can('documents.manage')
<form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">@csrf
    <input type="hidden" name="owner_type" value="{{ $ownerType }}"><input type="hidden" name="owner_id" value="{{ $owner->id }}">
    <div class="form-grid">
        <x-field name="title" :label="__('Title')" required />
        <x-select name="category" :label="__('Category')" :options="collect(\App\Domain\Document\Models\Document::CATEGORIES)->mapWithKeys(fn ($c) => [$c => __('enums.doc_category.'.$c)])" />
    </div>
    <x-field name="file" type="file" :label="__('File (PDF, image, Office — 10 MB max)')" required />
    <button class="btn btn-primary"><x-icon name="upload" size="16" />{{ __('Upload') }}</button>
</form>
@endcan
</div>
