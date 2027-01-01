@extends('layouts.app')

@section('title', $user->name . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@include('partials.form-styles')
@include('partials.photo-styles')
@include('partials.profile-styles')
@include('partials.detail-styles')

@php
    $money = fn ($amount) => number_format((float) $amount, 0, ',', ' ');
    $tel = fn (?string $number) => [$number, 'tel:' . preg_replace('/[^\d+]/', '', (string) $number)];
    $is = fn (string $role) => $user->hasRole($role);
    $isRequest = $user->isMembershipRequest();
    $staff = $user->hasAnyRole(['collector', 'treasurer']);
    $onlyCollector = $is('collector') && ! $is('member');
    $edit = $onlyCollector ? route('admin.collectors.edit', $user) : route('admin.users.edit', $user);
    $back = $onlyCollector ? route('admin.collectors.index') : route('admin.users.index');
    $initials = collect(preg_split('/[\s\-]+/u', trim($user->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $states = ['pending' => 'pending', 'under_verification' => 'pending', 'rejected' => 'off', 'defaulted' => 'off', 'inactive' => 'off', 'suspended' => 'off'];
    $since = ($is('member') ? $user->membership_date : $user->employment_date) ?? $user->created_at;
    $code = $user->membership_number ?? $user->employee_id;
@endphp

@push('styles')
<style>
    .pn-photo { cursor: default; }
    .pn-photo span { color: #fff; }
    .pf-who .sd-actions { justify-content: flex-end; }
    .pf-who .sd-btn.light { background: transparent; color: #fff; border: 1px solid #7fa68e; }
    .pf-who .sd-btn.light:hover { background: #0b5a2f; }
    .pn-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; }
    .pf-hero .sd-state { color: #fff; }
    .pn-zone-list { margin: 14px 0 0; padding: 0; list-style: none; display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px; }
    .pn-zone-list a { display: block; padding: 14px 18px; border: 1px solid var(--line); border-radius: 12px; color: var(--green); font-weight: 600; text-decoration: none; }
    .pn-zone-list a:hover { border-color: var(--green); }
    .pn-zone-list span { display: block; color: var(--muted); font-weight: 400; }
    @media (max-width: 760px) { .pf-who .sd-actions { width: 100%; } .pn-meta { justify-content: center; } }
</style>
@endpush

@section('content')
@include('partials.whatsapp-invite', ['user' => $user])
<div class="sd">
    <header class="pf-hero">
        <div class="pf-who">
            <div class="pf-photo pn-photo">@if ($user->profile_photo)<img src="{{ asset('storage/' . $user->profile_photo) }}" alt="">@else<span aria-hidden="true">{{ $initials }}</span>@endif</div>
            <div>
                <h1>{{ $user->name }}</h1>
                <p class="pn-meta">
                    @foreach ($user->roles as $given)<span class="pf-role" style="margin: 0">{{ __($given->name) }}</span>@endforeach
                    @if ($code)<span>{{ $code }}</span>@endif
                    <span class="sd-state {{ $states[$user->status] ?? '' }}">{{ $isRequest ? __('lr_incomplete') : translate_status($user->status) }}</span>
                </p>
                <p style="margin-top: 8px">@if ($is('member')){{ $user->zone?->name ?? __('wa_no_zone') }} · @endif{{ __('ul_since', ['date' => $since?->format('d/m/Y')]) }}</p>
            </div>
            <div class="sd-actions">
                <a class="sd-btn light" href="{{ $back }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
                <a class="sd-btn" href="{{ $edit }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __($isRequest ? 'ul_fill' : 'edit') }}</a>
            </div>
        </div>
        @if ($figures)@include('admin.loans.partials.figures')@endif
    </header>

    <div class="fm">
        <div>
            @if ($months)
                <section class="sd-box">
                    <h2>{{ __('pn_months') }}</h2>
                    @if ($months->sum('repaid') + $months->sum('saved') > 0)
                        @include('admin.reports.partials.chart', ['id' => 'collected-chart', 'title' => __('pn_months'), 'labels' => $months->pluck('label'), 'series' => [[__('ad_deposits'), $months->pluck('saved')], [__('rt_received'), $months->pluck('repaid')]]])
                    @else<p class="sd-done">{{ __('pn_no_operations') }}</p>@endif
                </section>
                <section class="sd-box">
                    <h2>{{ __('assigned_collection_zones') }}</h2>
                    @if ($user->zones->isEmpty())<p class="dt-text">{{ __('no_zone_assigned') }}</p>
                    @else
                        <ul class="pn-zone-list">
                            @foreach ($user->zones as $zone)
                                @php $figure = $zoneFigures[$zone->id] ?? null; @endphp
                                <li><a href="{{ route('admin.zones.show', $zone) }}">{{ $zone->name }}<span>{{ __('cl_members') }} : {{ $figure->members ?? 0 }}@if ($figure?->late) · <b class="la-warn">{{ trans_choice('cl_late', $figure->late, ['count' => $figure->late]) }}</b>@endif</span></a></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
                <section class="sd-box">
                    <h2>{{ __('pn_operations') }}</h2>
                    @if ($operations->isEmpty())<p class="sd-done">{{ __('pn_no_operations') }}</p>
                    @else
                        <table class="la-table">
                            <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                            <tbody>
                                @foreach ($operations as $line)
                                    <tr>
                                        <td data-label="{{ __('ad_member') }}"><div>@if ($line->member)<a href="{{ route('admin.users.show', $line->member) }}">{{ $line->member->name }}</a>@else{{ __('ad_deleted') }}@endif<span class="la-sub">{{ $line->member?->membership_number }}</span></div></td>
                                        <td data-label="{{ __('ph_when') }}">{{ $line->date?->format('d/m/Y') }}</td>
                                        <td data-label="{{ __('sv_operation') }}"><a href="{{ $line->link }}">{{ __($line->kind) }}</a></td>
                                        <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $line->out ? '−' : '+' }} {{ $money($line->amount) }} CDF</strong></td>
                                        <td data-label="{{ __('sd_status') }}"><span class="sd-state {{ $states[$line->status] ?? '' }}">{{ translate_status($line->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
            @endif

            @if ($is('member') || $loans->isNotEmpty())
                @if (offers('credit'))
                <section class="sd-box">
                    <div class="sd-top"><h2>{{ __('pn_loans') }}</h2>@if ($loans->count() > 5 && $code)<a href="{{ route('admin.loans.index', ['search' => $code]) }}">{{ __('view_all') }}</a>@endif</div>
                    @if ($loans->isEmpty())<p class="sd-done">{{ __('pn_no_loans') }}</p>
                    @else
                        <table class="la-table">
                            <thead><tr><th>{{ __('application_no') }}</th><th class="num">{{ __('ph_paid') }}</th><th class="num">{{ __('rt_repaid') }}</th><th class="num">{{ __('rt_left') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                            <tbody>
                                @foreach ($loans->take(5) as $loan)
                                    @php $runs = in_array($loan->status, \App\Models\LoanApplication::RUNNING, true); @endphp
                                    <tr>
                                        <td data-label="{{ __('application_no') }}"><div><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->application_number }}</a><span class="la-sub">{{ $loan->created_at->format('d/m/Y') }}</span></div></td>
                                        <td data-label="{{ __('ph_paid') }}" class="num"><span class="money">{{ $money((float) $loan->amount_approved ?: $loan->amount_applied) }} CDF</span></td>
                                        <td data-label="{{ __('rt_repaid') }}" class="num"><span class="money">{{ $money($sums[$loan->id]['paid']) }} CDF</span></td>
                                        <td data-label="{{ __('rt_left') }}" class="num"><div>@if ($runs)<span class="money">{{ $money($sums[$loan->id]['remaining']) }} CDF</span>@if ($loan->late_days)<br><span class="ul-late">{{ __('lo_late_since', ['count' => $loan->late_days]) }}</span>@endif @if ($sums[$loan->id]['penalties'] > 0)<span class="la-sub la-warn">{{ __('la_penalties', ['amount' => $money($sums[$loan->id]['penalties'])]) }}</span>@endif @else - @endif</div></td>
                                        <td data-label="{{ __('sd_status') }}"><span class="sd-state {{ $states[$loan->status] ?? '' }}">{{ translate_status($loan->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
                @endif
            @endif

            @if ($is('member') || $savings->isNotEmpty())
                @if (offers('savings'))
                <section class="sd-box">
                    <div class="sd-top"><h2>{{ __('recent_savings_transactions') }}</h2>@if ($savings->isNotEmpty() && $code)<a href="{{ route('admin.savings.index', ['search' => $code]) }}">{{ __('view_all') }}</a>@endif</div>
                    @if ($savings->isEmpty())<p class="sd-done">{{ __('pn_no_savings') }}</p>
                    @else
                        <table class="la-table">
                            <thead><tr><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('ph_by') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                            <tbody>
                                @foreach ($savings as $line)
                                    <tr>
                                        <td data-label="{{ __('ph_when') }}"><div><a href="{{ route('admin.savings.show', $line) }}">{{ $line->transaction_date?->format('d/m/Y') }}</a><span class="la-sub">{{ $line->transaction_number }}</span></div></td>
                                        <td data-label="{{ __('sv_operation') }}">{{ __($line->transaction_type) }}</td>
                                        <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $line->transaction_type === 'withdrawal' ? '−' : '+' }} {{ $money($line->amount) }} CDF</strong></td>
                                        <td data-label="{{ __('ph_by') }}">{{ $line->recorder?->name ?? '-' }}</td>
                                        <td data-label="{{ __('sd_status') }}"><span class="sd-state {{ $states[$line->status] ?? '' }}">{{ translate_status($line->status) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
                @endif
            @endif

            @if ($payments->isNotEmpty())
                <section class="sd-box">
                    <div class="sd-top"><h2>{{ __('pn_payments') }}</h2><a href="{{ route('admin.payments.history', ['user_id' => $user->id]) }}">{{ __('view_all') }}</a></div>
                    <table class="la-table">
                        <thead><tr><th>{{ __('ph_when') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('ph_method') }}</th><th>{{ __('ph_by') }}</th></tr></thead>
                        <tbody>
                            @foreach ($payments as $line)
                                <tr>
                                    <td data-label="{{ __('ph_when') }}"><div><a href="{{ route('admin.payments.receipt', $line) }}">{{ $line->payment_date?->format('d/m/Y') }}</a><span class="la-sub">{{ $line->receipt_number }}</span></div></td>
                                    <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $money($line->amount) }} CDF</strong></td>
                                    <td data-label="{{ __('ph_method') }}">{{ __($line->payment_method) }}</td>
                                    <td data-label="{{ __('ph_by') }}">{{ $line->recorder?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            @if ($assigned->isNotEmpty())
                <section class="sd-box">
                    <h2>{{ __('assigned_loans') }}</h2>
                    <table class="la-table">
                        <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('application_no') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                        <tbody>
                            @foreach ($assigned->take(10) as $loan)
                                <tr>
                                    <td data-label="{{ __('ad_member') }}">{{ $loan->user?->name ?? __('ad_deleted') }}</td>
                                    <td data-label="{{ __('application_no') }}"><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->application_number }}</a></td>
                                    <td data-label="{{ __('ph_paid') }}" class="num"><span class="money">{{ $money((float) $loan->amount_approved ?: $loan->amount_applied) }} CDF</span></td>
                                    <td data-label="{{ __('sd_status') }}"><span class="sd-state {{ $states[$loan->status] ?? '' }}">{{ translate_status($loan->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            <section class="sd-box">
                <h2>{{ __('personal_information') }}</h2>
                @include('partials.details', ['facts' => [
                    __('phone_number') => $tel($user->phone_number),
                    __('email_address') => [$user->email, "mailto:{$user->email}"],
                    __('physical_address') => $user->address,
                    __('national_id_passport') => $user->national_id ?: $user->id_document_number,
                    __('gender') => $user->gender ? __($user->gender) : null,
                ] + ($is('member') ? [
                    __('biz_activity') => $user->activity,
                    __('birth_date') => $user->birth_date?->format('d/m/Y'),
                    __('membership_date') => $user->membership_date?->format('d/m/Y'),
                    __('zn_collectors') => $user->zone?->collectors->pluck('name')->implode(', '),
                ] : []) + ($staff ? [
                    __('position') => $user->position,
                    __('employment_date') => $user->employment_date?->format('d/m/Y'),
                ] : [])])
            </section>
            <section class="sd-box">
                <h2>{{ __('next_of_kin') }}</h2>
                @include('partials.details', ['facts' => [
                    __('name') => $user->next_of_kin_name,
                    __('phone') => $tel($user->next_of_kin_phone),
                    __('relationship') => $user->next_of_kin_relationship,
                ]])
            </section>
        </div>

        <aside class="fm-side">
            <section class="sd-box dt-side">
                @if ($missing)
                    <h2>{{ __('pn_todo') }}</h2>
                    <ul class="pf-missing">
                        @foreach ($missing as $field => $label)<li><a href="{{ $edit }}#{{ $field === 'pin_code' ? 'pin' : $field }}">{{ $label }}<i class="fas fa-chevron-right" aria-hidden="true"></i></a></li>@endforeach
                    </ul>
                @else
                    <h2>{{ __('pn_full') }}</h2>
                    <p class="sd-done" style="padding: 0"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('pn_full_text') }}</p>
                @endif
            </section>
            @if ($is('member') && $user->membership_number)
                @php $card = $user->card; $reason = \App\Models\MemberCard::nextReason($card); @endphp
                <section class="sd-box dt-side">
                    <h2>{{ __('mk_card') }}</h2>
                    <p style="margin: 8px 0 14px">@include('admin.cards.state')<span class="la-sub">{{ $card ? __('mk_until', ['date' => $card->expires_at->format('d/m/Y')]) : __('mk_unpaid_text') }}</span></p>
                    @if ($card?->printable())<a class="sd-btn{{ $reason === null ? '' : ' light' }}" href="{{ route('admin.users.pvc-card', $user) }}" target="_blank" rel="noopener">{{ __($reason === null ? 'mk_print' : 'mk_see') }}</a>@endif
                    <a class="sd-btn{{ in_array($reason, ['new', 'renewal'], true) ? '' : ' light' }}" href="{{ route('admin.cards.create', ['user_id' => $user->id]) }}">{{ __(['new' => 'mk_pay', 'renewal' => 'mk_renew'][$reason] ?? 'mk_manage') }}</a>
                </section>
            @endif
            <section class="sd-box dt-side">
                <h2>{{ __('actions') }}</h2>
                @if ($is('member') && $user->status === 'active')
                    @if (offers('credit'))@if ($loans->whereIn('status', \App\Models\LoanApplication::RUNNING)->isNotEmpty())<a class="sd-btn" href="{{ route('admin.payments.collect', ['user_id' => $user->id]) }}">{{ __('pn_collect') }}</a>@endif @endif
                    @if (offers('savings'))<a class="sd-btn light" href="{{ route('admin.savings.create', ['user_id' => $user->id]) }}">{{ __('pn_saving') }}</a>@endif
                @endif
                @if (! $user->is(auth()->user()) && ! $isRequest)
                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" @if ($user->status === 'active') onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ul_sure_deactivate', ['name' => $user->name])) }})" @endif>
                        @csrf
                        <button type="submit" class="sd-btn light">{{ __($user->status === 'active' ? 'deactivate' : 'activate') }}</button>
                    </form>
                @endif
                @if ($canDelete)
                    <form method="POST" action="{{ $onlyCollector ? route('admin.collectors.destroy', $user) : route('admin.users.destroy', $user) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__($onlyCollector ? 'cl_sure_delete' : 'ul_sure_delete', ['name' => $user->name])) }})">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sd-btn light danger">{{ __('delete') }}</button>
                    </form>
                @endif
            </section>
            <section class="sd-box dt-side">
                <h2>{{ __('pn_account') }}</h2>
                @include('partials.details', ['facts' => [
                    __('pn_sign_in') => __($user->pin_code ? 'pn_by_pin' : 'pn_by_password'),
                    __('registered_on') => $user->created_at?->format('d/m/Y'),
                ]])
            </section>
        </aside>
    </div>
</div>
@endsection
