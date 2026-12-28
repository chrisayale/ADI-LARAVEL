@extends('layouts.app')

@section('title', __('mp_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('partials.form-styles')

@push('styles')
<style>
    .mp-row { display: grid; grid-template-columns: minmax(0, 1fr) 280px; gap: 4px 20px; align-items: center; padding: 14px 0; border-top: 1px solid var(--line); }
    .mp-form .mp-row label { margin: 0; }
    .mp-row small { display: block; color: var(--muted); font-size: .92rem; font-weight: 400; }
    .mp-note { grid-column: 2; }
    .mp-form .mp-note label { display: flex; align-items: center; gap: 10px; min-height: 44px; color: #17231c; cursor: pointer; }
    .mp-note input { width: 20px; height: 20px; accent-color: var(--green); }
    .mp-save { position: sticky; bottom: 0; margin: 0 -4px; padding: 14px 4px; border-top: 1px solid var(--line); background: #fff; }
    @media (max-width: 640px) { .mp-row { grid-template-columns: minmax(0, 1fr); } .mp-note { grid-column: 1; } .mp-save .sd-btn { width: 100%; } }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('mp_title') }}</h1><p style="max-width: 75ch">{{ __('mp_intro', ['count' => $total]) }}</p></div>
        <a href="{{ route('admin.users.index') }}" class="sd-btn light"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
    </div>

    <div class="sd-box">
        <form method="GET" action="{{ route('admin.users.phones') }}" class="la-filter">
            <div style="flex: 0 1 300px"><label for="zone">{{ __('zone') }}</label>
                <select id="zone" name="zone" onchange="this.form.submit()">
                    <option value="">{{ __('all_zones') }}</option>
                    @foreach ($zones as $item) <option value="{{ $item->id }}" @selected($zone === $item->id)>{{ $item->name }}</option> @endforeach
                </select></div>
            <noscript><button class="sd-btn">{{ __('filter') }}</button></noscript>
        </form>
        @if ($members->isEmpty())
            <p class="sd-done">{{ __('mp_done') }}</p>
        @else
            @if ($errors->any()) <p class="la-error" role="alert">{{ __('mp_check') }}</p> @endif
            <form class="mp-form" method="POST" action="{{ route('admin.users.phones.store') }}">
                @csrf
                <input type="hidden" name="zone" value="{{ $zone }}">
                @foreach ($members as $member)
                    @php $bad = $errors->first("phones.{$member->id}"); $taken = $errors->first("shared.{$member->id}"); @endphp
                    <div class="mp-row">
                        <label for="phone-{{ $member->id }}"><strong>{{ $member->name }}</strong><small>{{ implode(' · ', array_filter([$member->membership_number, $member->zone?->name, $member->address])) }}</small></label>
                        <input type="tel" class="fm-input" id="phone-{{ $member->id }}" name="phones[{{ $member->id }}]" value="{{ $bad || $taken ? old("phones.{$member->id}") : '' }}"
                            placeholder="0970 000 001" maxlength="30" autocomplete="off" @if ($bad || $taken) aria-invalid="true" aria-describedby="note-{{ $member->id }}" @endif>
                        @if ($bad || $taken)
                            <div class="mp-note fm-error" id="note-{{ $member->id }}">{{ $bad ?: $taken }}
                                @if ($taken) <label><input type="checkbox" name="shared[{{ $member->id }}]" value="1"> {{ __('mp_share') }}</label> @endif
                            </div>
                        @endif
                    </div>
                @endforeach
                <div class="mp-save"><button type="submit" class="sd-btn">{{ __('mp_save') }}</button></div>
            </form>
        @endif
    </div>
</div>
@endsection
