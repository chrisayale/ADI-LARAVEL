{{-- Two SACCOs may share a name, but the super admin must know it before deciding --}}
@if ($sameName)
    <p class="dt-note" role="note">{{ __('rv_same_name', ['name' => $sameName->name, 'code' => $sameName->code]) }} <a href="{{ route('super-admin.sacos.show', $sameName) }}">{{ __('rv_open_sacco') }}</a></p>
@endif
