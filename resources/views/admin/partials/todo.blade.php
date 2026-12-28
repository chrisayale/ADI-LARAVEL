{{-- What needs attention. $items: [icon, title, count, text, link, button]; the key "late" is in yellow --}}
<h2>{{ __('ul_todo') }}</h2>
@if (count($items))
    <ul class="sd-todo">
        @foreach ($items as $key => [$icon, $title, $count, $text, $link, $button])
            <li @class(['warn' => $key === 'late'])>
                <i class="fas {{ $icon }}" aria-hidden="true"></i>
                <div><strong>{{ $title }} : {{ $count }}</strong><span>{{ $text }}</span></div>
                <a class="sd-btn light" href="{{ $link }}" aria-label="{{ $button }} : {{ $title }}">{{ $button }}</a>
            </li>
        @endforeach
    </ul>
@else
    <p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ $none ?? __('ul_todo_none') }}</p>
@endif
