@extends('layouts.app')

@section('title', __('biz_title') . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('biz_title') }}</h1><p>{{ __('biz_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('admin.users.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
    </div>

    <form class="fm" method="POST" action="{{ route('admin.activities.update') }}">
        @csrf
        @method('PUT')
        <div>
            <section class="sd-box">
                <x-field name="activities" type="textarea" :label="__('biz_list')" :help="__('biz_list_help')" :value="implode(PHP_EOL, $list)" required style="min-height: 440px" />
            </section>
            <div class="fm-send"><button type="submit" class="sd-btn">{{ __('pn_save') }}</button></div>
        </div>
        <aside class="sd-box fm-side">
            <h2>{{ __('biz_others') }}</h2>
            @if ($others->isEmpty())
                <p>{{ __('biz_others_none') }}</p>
            @else
                <p>{{ __('biz_others_text') }}</p>
                <ul>@foreach ($others as $name => $members)<li>{{ $name }} ({{ $members }})</li>@endforeach</ul>
            @endif
        </aside>
    </form>
</div>
@endsection
