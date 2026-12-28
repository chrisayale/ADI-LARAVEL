@php $tone = ['pending' => 'pending', 'under_verification' => 'pending', 'verified' => 'pending', 'rejected' => 'off', 'defaulted' => 'off'][$loan->status] ?? ''; @endphp
<span class="sd-state {{ $tone }}">{{ $loan->incomplete ? __('mb_incomplete') : translate_status($loan->status) }}</span>
