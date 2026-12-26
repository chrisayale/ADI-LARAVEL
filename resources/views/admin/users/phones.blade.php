@extends('layouts.app')

@section('title', __('mp_title'))

@push('styles')
<style>
    .mp-row { display: grid; grid-template-columns: minmax(0, 1fr) 280px; gap: 4px 20px; align-items: center; padding: 12px 0; border-bottom: 1px solid #e6ebe8; }
    .mp-row label { margin: 0; }
    .mp-row small { display: block; color: #5b6b62; }
    .mp-row input[type=tel] { min-height: 44px; }
    .mp-note { grid-column: 2; }
    .mp-save { position: sticky; bottom: 0; background: #fff; padding: 14px 0; }
    @media (max-width: 640px) { .mp-row { grid-template-columns: 1fr; } .mp-note { grid-column: 1; } .mp-save .btn { width: 100%; } }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
        <h1 class="h3 mb-0 text-gray-800">{{ __('mp_title') }}</h1>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary d-inline-flex align-items-center" style="min-height: 44px;"><i class="fas fa-arrow-left me-2" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
    </div>
    <p style="max-width: 75ch">{{ __('mp_intro', ['count' => $total]) }}</p>

    <form method="GET" action="{{ route('admin.users.phones') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <label for="zone">{{ __('zone') }}</label>
        <select class="form-select" id="zone" name="zone" style="min-height: 44px; width: auto;" onchange="this.form.submit()">
            <option value="">{{ __('all_zones') }}</option>
            @foreach ($zones as $item) <option value="{{ $item->id }}" @selected($zone === $item->id)>{{ $item->name }}</option> @endforeach
        </select>
        <noscript><button class="btn btn-primary">{{ __('filter') }}</button></noscript>
    </form>

    <div class="card shadow-sm border-0"><div class="card-body p-4">
        @if ($members->isEmpty())
            <p class="mb-0">{{ __('mp_done') }}</p>
        @else
            @if ($errors->any()) <p class="text-danger" role="alert">{{ __('mp_check') }}</p> @endif
            <form method="POST" action="{{ route('admin.users.phones.store') }}">
                @csrf
                <input type="hidden" name="zone" value="{{ $zone }}">
                @foreach ($members as $member)
                    @php $bad = $errors->first("phones.{$member->id}"); $taken = $errors->first("shared.{$member->id}"); @endphp
                    <div class="mp-row">
                        <label for="phone-{{ $member->id }}"><strong>{{ $member->name }}</strong><small>{{ implode(' · ', array_filter([$member->membership_number, $member->zone?->name, $member->address])) }}</small></label>
                        <input type="tel" class="form-control @if ($bad || $taken) is-invalid @endif" id="phone-{{ $member->id }}" name="phones[{{ $member->id }}]" value="{{ $bad || $taken ? old("phones.{$member->id}") : '' }}"
                            placeholder="0970 000 001" maxlength="30" autocomplete="off" @if ($bad || $taken) aria-describedby="note-{{ $member->id }}" @endif>
                        @if ($bad || $taken)
                            <div class="mp-note text-danger" id="note-{{ $member->id }}">{{ $bad ?: $taken }}
                                @if ($taken) <label class="d-block text-body"><input type="checkbox" name="shared[{{ $member->id }}]" value="1"> {{ __('mp_share') }}</label> @endif
                            </div>
                        @endif
                    </div>
                @endforeach
                <div class="mp-save"><button type="submit" class="btn btn-primary" style="min-height: 44px;"><i class="fas fa-save me-2" aria-hidden="true"></i>{{ __('mp_save') }}</button></div>
            </form>
        @endif
    </div></div>
</div>
@endsection
