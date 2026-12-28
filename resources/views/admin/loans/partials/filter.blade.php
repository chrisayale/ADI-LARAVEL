{{-- Search and period of a loan list. $action: route; $hidden: values kept; $selects: more lists [name => [label, choices, value]]; $hint: example in the search box; $blanks: first choice of a list; $anchor: place of the list on the page; $dates: [date_from, date_to] --}}
@php
    $selects ??= [];
@endphp
@php
    $hidden ??= [];
@endphp
<form class="la-filter" method="GET" action="{{ route($action) . ($anchor ?? '') }}" role="search">
    @foreach ($hidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
    <div>
        <label for="search">{{ __('la_search') }}</label>
        <input type="search" id="search" name="search" value="{{ $search }}" maxlength="100" placeholder="{{ $hint ?? __('la_search_hint') }}">
    </div>
    @isset($period)
        <div>
            <label for="date_range">{{ $periodLabel ?? __('la_period') }}</label>
            <select id="date_range" name="date_range" onchange="this.form.submit()">
                <option value="">{{ __('la_always') }}</option>
                @foreach (['today' => 'today', 'week' => 'this_week', 'month' => 'this_month', 'quarter' => 'this_quarter', 'year' => 'this_year'] as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
        </div>
    @endisset
    @isset($dates)
        @foreach (['date_from' => __('sv_from'), 'date_to' => __('sv_to')] as $name => $label)
            <div><label for="{{ $name }}">{{ $label }}</label><input type="date" id="{{ $name }}" name="{{ $name }}" value="{{ $dates[$name] ?? '' }}"></div>
        @endforeach
    @endisset
    @foreach ($selects as $name => [$label, $choices, $current])
        <div>
            <label for="filter-{{ $name }}">{{ $label }}</label>
            <select id="filter-{{ $name }}" name="{{ $name }}" onchange="this.form.submit()">
                <option value="">{{ $blanks[$name] ?? __('la_all_choices') }}</option>
                @foreach ($choices as $value => $text) <option value="{{ $value }}" @selected((string) $current === (string) $value)>{{ $text }}</option> @endforeach
            </select>
        </div>
    @endforeach
    <button type="submit" class="sd-btn"><i class="fas fa-search" aria-hidden="true"></i>{{ __('search') }}</button>
    @if ($filtered) <a class="sd-btn light" href="{{ route($action, $hidden) . ($anchor ?? '') }}">{{ __('la_clear') }}</a> @endif
</form>
