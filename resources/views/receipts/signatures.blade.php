{{-- Who recorded the money, and the member. $record: a payment or savings transaction --}}
<div class="rcp-sign">
    <div><span>{{ __(match (true) { (bool) $record->recorder?->hasRole('collector') => 'collector_signature', (bool) $record->recorder?->hasRole('treasurer') => 'treasurers_signature', default => 'authorized_signature' }) }}</span>{{ $record->recorder?->name }}</div>
    <div><span>{{ __('member_signature') }}</span>{{ $record->user?->name }}</div>
</div>
