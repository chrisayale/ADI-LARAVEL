{{-- The last operations of a member. $recent, $area (admin or treasurer) --}}
@php $office = $area === 'admin'; $money = fn ($amount) => number_format($amount, 0, ',', ' '); @endphp
<table class="la-table mt-2">
    <thead><tr><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th><th>{{ __('ph_by') }}</th></tr></thead>
    <tbody>
        @foreach ($recent as $transaction)
            <tr>
                <td data-label="{{ __('ph_when') }}">@if ($office || $transaction->recorded_by === auth()->id())<a href="{{ route("{$area}.savings.show", $transaction) }}">{{ $transaction->transaction_date->format('d/m/Y') }}</a>@else{{ $transaction->transaction_date->format('d/m/Y') }}@endif</td>
                <td data-label="{{ __('sv_operation') }}">{{ __($transaction->transaction_type) }}</td>
                <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $transaction->transaction_type === 'deposit' ? '+' : '−' }} {{ $money($transaction->amount) }} CDF</strong></td>
                <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $transaction->status === 'pending', 'off' => $transaction->status === 'rejected'])>{{ translate_status($transaction->status) }}</span></td>
                <td data-label="{{ __('ph_by') }}">{{ $transaction->recorder?->name ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
