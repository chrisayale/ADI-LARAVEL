@extends('layouts.guest')

@section('title', __('services') . ' - ADI-digital')

@section('content')
    @include('partials.site-nav')

    <div class="pub pub-head">
        <svg viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true">
            <path fill="#4fae12" d="M0 40c380 90 920 84 1440-40v140H0z"/>
            <path fill="#8ed60a" d="M0 66c380 84 920 78 1440-40v114H0z"/>
            <path fill="#fff" d="M0 88c400 74 940 60 1440-40v92H0z"/>
        </svg>
        <div class="pub-in"><h1>{{ __('pub_services_title') }}</h1><p>{{ __('pub_services_lead') }}</p></div>
    </div>

    <div class="pub">
        <div class="pub-in pub-roles">
            @foreach (['admin', 'treasurer', 'collector', 'member'] as $role)
                <div>
                    <h2>{{ __("pub_role_{$role}") }}</h2>
                    <ul>
                        @foreach (explode('|', __("pub_role_{$role}_list")) as $item)
                            <li><i class="fas fa-check" aria-hidden="true"></i><span>{{ $item }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>

    @include('partials.site-footer')
@endsection
