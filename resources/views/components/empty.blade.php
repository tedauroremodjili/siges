@props(['colspan' => 1, 'message' => null, 'icon' => 'inbox'])
{{-- Empty-state row for <x-table>. --}}
<tr class="empty-row"><td colspan="{{ $colspan }}"><div class="empty"><x-icon :name="$icon" size="28" /><span>{{ $message ?? __('Nothing to show yet.') }}</span>{{ $slot }}</div></td></tr>
