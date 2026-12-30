{{-- Home of an FC that works with neither savings nor credit --}}
@extends('layouts.app')

@section('title', __('dashboard') . ' - ADI-digital')

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head"><div><h1>{{ __('sd_hello', ['name' => auth()->user()->name]) }}</h1><p>{{ auth()->user()->sacco?->name }} · {{ now()->translatedFormat('l j F Y') }}</p></div>
        @if (auth()->user()->hasRole('admin'))<div class="sd-actions"><a class="sd-btn light" href="{{ route('admin.users.index') }}"><i class="fas fa-users" aria-hidden="true"></i>{{ __('gr_members') }}</a></div>@endif
    </div>
    @include('partials.group-services')
</div>
@endsection
