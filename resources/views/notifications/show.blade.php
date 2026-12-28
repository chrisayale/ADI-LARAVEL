@extends('layouts.app')

@section('title', $notification->title . ' - ADI-digital')

@include('notifications.styles')
@include('partials.detail-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('msg_notification_details') }}</h1><p>{{ $notification->created_at->format('d/m/Y H:i') }}</p></div>
        <div class="sd-actions">
            <a class="sd-btn light" href="{{ route('notifications.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('msg_notifications') }}</a>
            <form method="POST" action="{{ route('notifications.destroy', $notification) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('msg_delete_this_notification')) }})">@csrf @method('DELETE')<button type="submit" class="sd-btn light danger">{{ __('delete') }}</button></form>
        </div>
    </div>

    <article class="sd-box">
        <div class="nt-top"><span class="nt-icon"><i class="fas {{ $notification->icon }}" aria-hidden="true"></i></span><div><h2>{{ $notification->title }}</h2><span class="la-sub">{{ __("notification_type_{$notification->type}") }} · {{ $notification->sender?->name ?? __('nt_automatic') }}</span></div></div>
        <p class="nt-text">{{ $notification->message }}</p>
    </article>

    @if ($notification->data)
        <section class="sd-box">
            <h2>{{ __('tz_details') }}</h2>
            @include('partials.details', ['facts' => collect($notification->data)->mapWithKeys(fn ($value, $key) => [__($key) => is_scalar($value) || $value === null ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)])->all()])
        </section>
    @endif
</div>
@endsection
