@extends('layouts.app')

@section('title', __('my_profile') . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.detail-styles')

@php
    $money = \App\Services\WhatsApp\Notifier::money(...);
    $phone = fn (?string $number) => [$number, 'tel:' . preg_replace('/[^\d+]/', '', (string) $number)];
    $role = fn (string $name) => $user->hasRole($name);
    $initials = collect(preg_split('/[\s\-]+/u', trim($user->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $states = ['pending' => 'pending', 'under_verification' => 'pending', 'rejected' => 'off', 'defaulted' => 'off', 'cancelled' => 'off'];
    $personal = [
        __('full_name') => $user->name,
        __('email_address') => [$user->email, "mailto:{$user->email}"],
        __('phone_number') => $phone($user->phone_number),
        __('physical_address') => $user->address,
        __('national_id_passport') => $user->national_id ?: $user->id_document_number,
    ];
    $kin = array_filter([$user->next_of_kin_name, $user->next_of_kin_phone, $user->next_of_kin_relationship]);
@endphp

@push('styles')
<style>
    .pf-hero { position: relative; overflow: hidden; margin-bottom: 24px; border-radius: 16px; background: var(--deep); color: #fff; }
    .pf-who { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 20px 28px; padding: clamp(22px, 3vw, 34px); }
    .pf-photo { position: relative; width: 116px; height: 116px; margin: 0; cursor: pointer; }
    .pf-photo img, .pf-photo > span { width: 100%; height: 100%; border-radius: 50%; border: 4px solid #8ed60a; }
    .pf-photo img { display: block; object-fit: cover; background: #fff; }
    .pf-photo > span { display: grid; place-items: center; background: #0b5a2f; font: 700 2.3rem Montserrat, sans-serif; }
    .pf-photo i { position: absolute; right: -4px; bottom: -4px; width: 44px; height: 44px; border: 4px solid var(--deep); border-radius: 50%; display: grid; place-items: center; background: #fff; color: var(--green); }
    .pf-photo:hover i { background: #8ed60a; color: var(--deep); }
    .pf-photo:focus-within { outline: 3px solid #fff; outline-offset: 4px; border-radius: 50%; }
    .pf-who h1 { margin: 0 0 8px; font-size: clamp(1.45rem, 3vw, 2.1rem); line-height: 1.2; overflow-wrap: anywhere; }
    .pf-who p { margin: 0; color: #d5e6db; overflow-wrap: anywhere; }
    .pf-role { display: inline-block; margin-right: 6px; padding: 3px 12px; border-radius: 8px; background: #8ed60a; color: var(--deep); font-weight: 700; }
    .pf-who .sd-btn { background: #fff; color: var(--green); }
    .pf-who .sd-btn:hover { background: #e6f3d0; }
    #pf-status:not(:empty) { margin-top: 10px; color: #fff; font-weight: 600; }
    .pf-hero .sd-figures { margin: 0; border-radius: 0; padding-top: 24px; border-top: 1px solid #2b6343; background: none; }
    .pf-hero .sd-figures dd { font-size: clamp(1.35rem, 2.4vw, 2rem); }
    .pf-hero .sd-figures div:first-child { padding-left: clamp(22px, 3vw, 34px); }
    .pf-bar { height: 10px; border-radius: 5px; background: linear-gradient(#3f9a0c, #3f9a0c) no-repeat left / var(--part) 100% #e6ece8; }
    .pf-missing { list-style: none; margin: 0; padding: 0; }
    .fm-side .pf-missing li { display: block; }
    .fm-side .pf-missing li::before { content: none; }
    .pf-missing a { display: flex; justify-content: space-between; align-items: center; gap: 12px; min-height: 46px; padding: 8px 0; border-top: 1px solid var(--line); color: var(--green); font-weight: 600; text-decoration: none; }
    .pf-missing a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .pf-zones { list-style: none; display: flex; flex-wrap: wrap; gap: 10px; margin: 16px 0 0; padding: 0; }
    .pf-zones li { padding: 9px 16px; border-radius: 10px; background: #e6f3d0; color: var(--deep); font-weight: 600; }
    @media (max-width: 760px) {
        .pf-who { grid-template-columns: minmax(0, 1fr); justify-items: center; text-align: center; }
        .pf-who .sd-btn { width: 100%; }
        .pf-hero .sd-figures dd { font-size: 1.2rem; }
    }
    @media (max-width: 640px) {
        .pf-hero .sd-figures:not(.four) { grid-template-columns: minmax(0, 1fr); padding-top: 6px; }
        .pf-hero .sd-figures:not(.four) div { flex-direction: row-reverse; justify-content: space-between; align-items: center; gap: 16px; margin: 0 20px; padding: 13px 0 !important; }
        .pf-hero .sd-figures:not(.four) div + div { border-left: 0; border-top: 1px solid #2b6343; }
        .pf-hero .sd-figures:not(.four) dt { font-size: 1rem; }
    }
</style>
@endpush

@section('content')
<div class="sd">
    <header class="pf-hero">
        <div class="pf-who">
            <label class="pf-photo" title="{{ __('pf_photo_change') }}">
                @if ($user->profile_photo)<img id="pf-picture" src="{{ asset('storage/' . $user->profile_photo) }}" alt="">@else<span id="pf-picture" aria-hidden="true">{{ $initials }}</span>@endif
                <i class="fas fa-camera" aria-hidden="true"></i>
                <input type="file" id="pf-file" class="visually-hidden" accept="image/jpeg,image/png,image/gif" aria-label="{{ __('pf_photo_change') }}">
            </label>
            <div>
                <h1>{{ $user->name }}</h1>
                <p>
                    @foreach ($user->roles as $given)<span class="pf-role">{{ __($given->name) }}</span>@endforeach
                    {{ $user->sacco?->name }}
                </p>
                <p style="margin-top: 8px">{{ __($role('member') ? 'member_since' : 'pf_since') }} {{ (($role('member') ? $user->membership_date : null) ?? $user->created_at)?->translatedFormat('F Y') }}</p>
                <p id="pf-status" role="status"></p>
            </div>
            <a class="sd-btn" href="{{ route('profile.edit') }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('edit_profile') }}</a>
        </div>
        @if ($figures)
            <dl @class(['sd-figures', 'four' => count($figures) === 4])>
                @foreach ($figures as $label => $figure)<div><dt>{{ __($label) }}</dt><dd>{{ $figure }}</dd></div>@endforeach
                <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 8c320 24 780 26 1200-8v34H0z"/><path fill="#8ed60a" d="M0 18c320 18 780 18 1200-8v24H0z"/></svg>
            </dl>
        @endif
    </header>

    <div class="fm">
        <div>
            <section class="sd-box">
                <h2>{{ __('personal_information') }}</h2>
                @include('partials.details', ['facts' => $personal])
            </section>

            @if ($role('member'))
                <section class="sd-box">
                    <h2>{{ __('membership_details') }}</h2>
                    @include('partials.details', ['facts' => [
                        __('membership_number') => $user->membership_number,
                        __('membership_date') => $user->membership_date?->format('d/m/Y'),
                        __('zone') => $user->zone?->name,
                    ]])
                </section>
            @elseif ($role('treasurer'))
                <section class="sd-box">
                    <h2>{{ __('employment_details') }}</h2>
                    @include('partials.details', ['facts' => [
                        __('employee_id') => $user->employee_id,
                        __('position') => $user->position,
                        __('employment_date') => $user->employment_date?->format('d/m/Y'),
                    ]])
                </section>
            @elseif ($role('collector'))
                <section class="sd-box">
                    <h2>{{ __('assigned_collection_zones') }}</h2>
                    @if ($user->zones->isEmpty())<p class="dt-text">{{ __('no_zone_assigned') }}</p>
                    @else<ul class="pf-zones">@foreach ($user->zones as $zone)<li>{{ $zone->name }}</li>@endforeach</ul>@endif
                </section>
            @endif

            @if ($kin || $user->hasAnyRole(['member', 'treasurer', 'collector']))
                <section class="sd-box">
                    <h2>{{ __('next_of_kin') }}</h2>
                    @include('partials.details', ['facts' => [
                        __('name') => $user->next_of_kin_name,
                        __('phone') => $phone($user->next_of_kin_phone),
                        __('relationship') => $user->next_of_kin_relationship,
                    ]])
                </section>
            @endif

            @if ($savings->isNotEmpty())
                <section class="sd-box">
                    <div class="sd-top"><h2>{{ __('recent_savings_transactions') }}</h2><a href="{{ route('member.savings.transactions') }}">{{ __('view_all') }}</a></div>
                    <table>
                        <thead><tr><th>{{ __('date') }}</th><th>{{ __('type') }}</th><th class="num">{{ __('amount') }}</th><th class="num">{{ __('balance') }}</th></tr></thead>
                        <tbody>
                            @foreach ($savings as $line)
                                <tr>
                                    <td data-label="{{ __('date') }}">{{ $line->transaction_date?->format('d/m/Y') }}</td>
                                    <td data-label="{{ __('type') }}">{{ __($line->transaction_type) }}</td>
                                    <td data-label="{{ __('amount') }}" class="num money">{{ $money($line->amount) }}</td>
                                    <td data-label="{{ __('balance') }}" class="num money">{{ $money($line->balance_after) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            @if ($loans->isNotEmpty())
                <section class="sd-box">
                    <div class="sd-top">
                        <h2>{{ __($role('member') ? 'recent_loan_applications' : 'assigned_loans') }}</h2>
                        <a href="{{ route($role('member') ? 'member.loans.my-loans' : 'treasurer.loans.assigned') }}">{{ __('view_all') }}</a>
                    </div>
                    <table>
                        <thead><tr><th>{{ __($role('member') ? 'date' : 'member') }}</th><th>{{ __('application_no') }}</th><th class="num">{{ __('amount') }}</th><th>{{ __('status') }}</th></tr></thead>
                        <tbody>
                            @foreach ($loans as $loan)
                                <tr>
                                    <td data-label="{{ __($role('member') ? 'date' : 'member') }}">{{ $role('member') ? $loan->created_at->format('d/m/Y') : $loan->user?->name }}</td>
                                    <td data-label="{{ __('application_no') }}">{{ $loan->application_number }}</td>
                                    <td data-label="{{ __('amount') }}" class="num money">{{ $money($loan->amount_applied) }}</td>
                                    <td data-label="{{ __('status') }}"><span class="sd-state {{ $states[$loan->status] ?? '' }}">{{ translate_status($loan->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
        </div>

        <aside class="fm-side">
            <section class="sd-box dt-side">
                @if ($missing['fields'])
                    <h2>{{ __('pf_todo', ['percent' => $missing['done']]) }}</h2>
                    <div class="pf-bar" style="--part: {{ $missing['done'] }}%" aria-hidden="true"></div>
                    <p>{{ __('pf_todo_text') }}</p>
                    <ul class="pf-missing">
                        @foreach ($missing['fields'] as $field)
                            <li><a href="{{ route('profile.edit') }}#{{ $field }}">{{ __(['address' => 'physical_address', 'national_id' => 'national_id_passport'][$field] ?? $field) }}<i class="fas fa-chevron-right" aria-hidden="true"></i></a></li>
                        @endforeach
                    </ul>
                @else
                    <h2>{{ __('pf_complete') }}</h2>
                    <p class="sd-done" style="padding: 0"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('pf_complete_text') }}</p>
                @endif
            </section>
            <section class="sd-box dt-side">
                <h2>{{ __('pf_security') }}</h2>
                <p>{{ __('pf_security_text') }}</p>
                <a class="sd-btn light" href="{{ route('profile.edit') }}#current_password">{{ __('change_password') }}</a>
            </section>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const text = {{ \Illuminate\Support\Js::from(['sending' => __('pf_photo_sending'), 'failed' => __('pf_photo_failed'), 'size' => __('file_size_limit_2mb')]) }};
    const input = document.getElementById('pf-file'), status = document.getElementById('pf-status');
    input.addEventListener('change', async () => {
        const photo = input.files[0];
        input.value = '';
        if (!photo) return;
        if (photo.size > 2 * 1024 * 1024) { status.textContent = text.size; return; }
        const form = new FormData();
        form.append('profile_photo', photo);
        input.disabled = true;
        status.textContent = text.sending;
        try {
            const response = await fetch({{ \Illuminate\Support\Js::from(route('profile.update-photo', [], false)) }}, { method: 'POST', body: form, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } });
            const answer = await response.json();
            if (response.ok) {
                location.reload(); // the menu and the share of the profile change too
                return;
            }
            status.textContent = answer.errors?.profile_photo?.[0] || text.failed;
        } catch (error) { status.textContent = text.failed; }
        input.disabled = false;
    });
})();
</script>
@endpush
