@if(session('success'))<div class="alert alert-success" role="status"><x-icon name="check" size="16" /><div>{{ session('success') }}</div></div>@endif
@if(session('error'))
    <div class="alert alert-error" role="alert"><x-icon name="x" size="16" />
        <div>{{ session('error') }}
            @if(session('error_details'))<ul>@foreach(session('error_details') as $d)<li>{{ $d }}</li>@endforeach</ul>@endif
        </div>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-error" role="alert"><x-icon name="x" size="16" />
        <div>{{ __('Please correct the errors below.') }}
            <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    </div>
@endif
