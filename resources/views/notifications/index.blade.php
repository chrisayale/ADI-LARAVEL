@extends('layouts.app')

@section('title', __('msg_notifications') . ' - ADI-digital')

@include('notifications.styles')

@php $ask = fn ($key) => 'return confirm(' . \Illuminate\Support\Js::from(__($key)) . ')'; @endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('msg_notifications') }}</h1><p>{{ trans_choice('nt_unread', $counts['unread'], ['count' => $counts['unread']]) }}</p></div>
        <div class="sd-actions">
            @if (auth()->user()->hasRole('admin'))<a class="sd-btn" href="{{ route('notifications.create') }}"><i class="fas fa-paper-plane" aria-hidden="true"></i>{{ __('nt_write') }}</a>@endif
            @if ($counts['unread'])<form method="POST" action="{{ route('notifications.mark-all-read') }}">@csrf<button type="submit" class="sd-btn light"><i class="fas fa-check-double" aria-hidden="true"></i>{{ __('nt_all_read') }}</button></form>@endif
        </div>
    </div>

    <div class="sd-box">
        <form class="la-filter nt-filter" method="GET" action="{{ route('notifications.index') }}">
            @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
            <div><label for="type">{{ __('sv_type') }}</label><select id="type" name="type" onchange="this.form.submit()"><option value="">{{ __('la_all_choices') }}</option>@foreach ($types as $name)<option value="{{ $name }}" @selected($type === $name)>{{ __("notification_type_{$name}") }}</option>@endforeach</select></div>
            <noscript><button type="submit" class="sd-btn">{{ __('search') }}</button></noscript>
        </form>
        @include('admin.loans.partials.tabs', ['action' => 'notifications.index', 'param' => 'filter', 'current' => $filter, 'keep' => array_filter(['type' => $type]),
            'tabs' => ['all' => [__('la_all'), $counts['all']], 'unread' => [__('nt_not_read'), $counts['unread']], 'read' => [__('nt_read'), $counts['read']]]])
        @if ($notifications->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'notifications.index', 'icon' => 'fa-bell', 'title' => __('nt_none'), 'text' => __('nt_none_text'), 'filtered' => $type !== '' || $filter !== 'all'])
        @else
            <ul class="nt-list">
                @foreach ($notifications as $note)
                    <li @class(['nt-new' => ! $note->isRead()])>
                        <span class="nt-icon"><i class="fas {{ $note->icon }}" aria-hidden="true"></i></span>
                        <div>
                            <h2>@unless ($note->isRead())<span class="nt-dot">{{ __('nt_new') }}</span>@endunless<a href="{{ route('notifications.show', $note) }}">{{ $note->title }}</a></h2>
                            <p>{{ \Illuminate\Support\Str::limit($note->message, 150) }}</p>
                            <span class="la-sub">{{ $note->created_at->format('d/m/Y H:i') }} · {{ $note->sender?->name ?? __('nt_automatic') }}</span>
                        </div>
                        <div class="la-acts">
                            @unless ($note->isRead())<form method="POST" action="{{ route('notifications.mark-read', $note) }}">@csrf<button type="submit" class="sd-btn light" aria-label="{{ __('nt_mark') }} : {{ $note->title }}">{{ __('nt_mark') }}</button></form>@endunless
                            <form method="POST" action="{{ route('notifications.destroy', $note) }}" onsubmit="{{ $ask('msg_delete_this_notification') }}">@csrf @method('DELETE')<button type="submit" class="sd-btn light danger" aria-label="{{ __('delete') }} : {{ $note->title }}">{{ __('delete') }}</button></form>
                        </div>
                    </li>
                @endforeach
            </ul>
            @include('admin.loans.partials.pages', ['list' => $notifications])
            @if ($counts['read'])<form method="POST" action="{{ route('notifications.delete-all-read') }}" onsubmit="{{ $ask('msg_delete_all_read_notifications') }}" class="mt-4">@csrf @method('DELETE')<button type="submit" class="sd-btn light">{{ __('nt_delete_read') }}</button></form>@endif
        @endif
    </div>
</div>
@endsection
