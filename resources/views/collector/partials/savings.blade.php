{{-- The last savings operations of a member; $recent, $none --}}
@if ($recent->isEmpty())<p class="sd-done">{{ $none }}</p>
@else
    <table class="la-table mt-2">
        <thead><tr><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th class="num">{{ __('sv_after') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
        <tbody>
            @foreach ($recent as $transaction)
                <tr>
                    <td data-label="{{ __('ph_when') }}"><strong>{{ $transaction->transaction_date->format('d/m/Y') }}</strong></td>
                    <td data-label="{{ __('sv_operation') }}">{{ __($transaction->transaction_type) }}</td>
                    <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $transaction->transaction_type === 'deposit' ? '+' : '−' }} {{ format_amount($transaction->amount) }} CDF</strong></td>
                    <td data-label="{{ __('sv_after') }}" class="num">@if ($transaction->status === 'approved')<span class="money">{{ format_amount($transaction->balance_after) }} CDF</span>@else - @endif</td>
                    <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $transaction->status === 'pending', 'off' => $transaction->status === 'rejected'])>{{ translate_status($transaction->status) }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif
