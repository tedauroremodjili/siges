{{-- Optional ID photo: preview (photo or initials), file picker, and "remove" for an existing photo. --}}
@props(['current' => null, 'initials' => '?', 'label' => null])
<div class="photo-input" data-photo-input>
    <div class="photo-preview" data-photo-preview>
        @if($current)<img src="{{ $current }}" alt="">@else<span>{{ $initials }}</span>@endif
    </div>
    <div class="photo-body">
        <label for="f-photo" class="photo-label">{{ $label ?? __('Photo') }} <span class="muted small">· {{ __('optional') }}</span></label>
        <input type="file" name="photo" id="f-photo" accept="image/jpeg,image/png,image/webp">
        <div class="hint">{{ __('JPG, PNG or WebP, 2 MB at most. You can add it later.') }}</div>
        @if($current)
            <label class="check small"><input type="checkbox" name="remove_photo" value="1"> {{ __('Remove the current photo') }}</label>
        @endif
        @error('photo')<div class="err">{{ $message }}</div>@enderror
    </div>
</div>
@once
@push('scripts')
<script>
document.querySelectorAll('[data-photo-input]').forEach(function (box) {
    const input = box.querySelector('input[type=file]');
    const preview = box.querySelector('[data-photo-preview]');
    input.addEventListener('change', function () {
        const file = input.files && input.files[0];
        if (!file) return;
        const img = document.createElement('img');
        img.alt = '';
        img.src = URL.createObjectURL(file);
        preview.replaceChildren(img);
        const remove = box.querySelector('input[name=remove_photo]');
        if (remove) remove.checked = false;
    });
});
</script>
@endpush
@endonce
