{{-- Dates of a report, with one list. $action, $dateFrom, $dateTo, $name, $label, $choices, $value, $blank --}}
<div class="sd-box rp-filter">
    @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="la-filter" method="GET" action="{{ route($action) }}">
        <div><label for="date_from">{{ __('sv_from') }}</label><input type="date" id="date_from" name="date_from" value="{{ $dateFrom->toDateString() }}"></div>
        <div><label for="date_to">{{ __('sv_to') }}</label><input type="date" id="date_to" name="date_to" value="{{ $dateTo->toDateString() }}"></div>
        <div><label for="{{ $name }}">{{ $label }}</label><select id="{{ $name }}" name="{{ $name }}"><option value="">{{ $blank }}</option>@foreach ($choices as $key => $text)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>@endforeach</select></div>
        <button type="submit" class="sd-btn">{{ __('rt_show') }}</button>
    </form>
    <nav class="rp-quick" aria-label="{{ __('rt_quick') }}">
        @foreach (['rt_this_month' => [today()->startOfMonth(), today()], 'rt_last_month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()], 'rt_this_year' => [today()->startOfYear(), today()]] as $key => [$start, $end])
            <a href="{{ route($action, array_filter(['date_from' => $start->toDateString(), 'date_to' => $end->toDateString(), $name => $value])) }}">{{ __($key) }}</a>
        @endforeach
    </nav>
</div>
