{{-- State of a membership card. $card: MemberCard or null --}}
@php $state = $card?->state() ?? 'none'; @endphp
<span @class(['sd-state', 'pending' => in_array($state, ['none', 'to_print', 'soon'], true), 'off' => $state === 'expired'])>{{ __("mk_state_{$state}") }}</span>
