<td data-label="{{ __('ad_member') }}"><div>
    <a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a>
    <span class="la-sub">{{ $loan->user?->membership_number }}</span>
</div></td>
