{{-- Running AVEC cycles and tontines, on the dashboards. $links: false for someone who only reads --}}
@php
    $isMember = auth()->user()->hasRole('member') && ! auth()->user()->hasRole(['admin', 'treasurer']);
    $canOpen = auth()->user()->hasRole(['admin', 'treasurer']);
    $cycles = offers('avec') ? \App\Models\AvecCycle::where('status', 'open')->when($isMember, fn ($query) => $query->whereHas('members', fn ($members) => $members->where('user_id', auth()->id())->whereNull('left_on')))->orderBy('id')->get() : collect();
    $tontines = offers('tontine') ? \App\Models\Tontine::where('status', 'running')->when($isMember, fn ($query) => $query->whereHas('members', fn ($members) => $members->where('user_id', auth()->id())))->orderBy('id')->get() : collect();
@endphp
@foreach (['avec' => [$cycles, 'fa-people-group', 'av_title', 'av_none'], 'tontine' => [$tontines, 'fa-rotate', 'tn_title', 'tn_none']] as $service => [$groups, $icon, $title, $none])
    @continue(! offers($service))
    @php $all = $isMember ? ($service === 'avec' ? 'member.avec' : 'member.tontines') : ($service === 'avec' ? 'avec.index' : 'tontines.index'); @endphp
    <section class="sd-box">
        <div class="sd-top"><h2>{{ __($title) }}</h2>@if ($isMember || $canOpen)<a href="{{ route($all) }}">{{ __('ad_open') }}</a>@endif</div>
        @if ($groups->isEmpty())<p class="sd-done">{{ __($none) }}</p>
        @else
            <ul class="sd-todo">
                @foreach ($groups as $group)
                    @php $next = $service === 'tontine' ? $group->rounds()->first(fn ($line) => ! $line->done) : null; @endphp
                    <li>
                        <i class="fas {{ $icon }}" aria-hidden="true"></i>
                        <div><strong>{{ $group->name }}</strong><span>@if ($service === 'avec'){{ __('av_summary', ['credit' => $group->money($group->balance('credit')), 'social' => $group->money($group->balance('social'))]) }}@elseif ($next){{ __('tn_summary', ['number' => $next->number, 'name' => $next->member->label(), 'date' => $next->date->format('d/m/Y')]) }}@endif</span></div>
                        @if ($canOpen)<a class="sd-btn light" href="{{ route($service === 'avec' ? 'avec.show' : 'tontines.show', $group) }}" aria-label="{{ __('ad_open') }} {{ $group->name }}">{{ __('ad_open') }}</a>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endforeach
