@extends('layouts.app')

@section('title', __('defaulters') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('defaulters') }}</h1>
            <p>{{ __('lo_late_intro') }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('admin.loans.export-report', array_filter(['type' => 'defaulters', 'search' => $search, 'status' => $follow])) }}"><i class="fas fa-download" aria-hidden="true"></i>{{ __('export_list') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('lo_late_loans') => $count,
        __('lo_late_amount') => [$amount, 'CDF'],
        __('lo_longest') => [$oldestDays, __('lo_days')],
        __('lo_no_follow') => $withoutFollowUp,
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.defaulters', 'selects' => ['status' => [__('lo_follow'), $steps, $follow], 'assigned_to' => [__('treasurer'), $treasurers->pluck('name', 'id'), $treasurerId]]])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.defaulters', 'icon' => 'fa-circle-check', 'title' => __('lo_late_none'), 'text' => __('lo_late_none_text')])
        @else
            <table class="la-table la-tight">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_loan') }}</th><th class="num">{{ __('lo_late_amount') }}</th><th>{{ __('ad_delay') }}</th><th>{{ __('lo_follow') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        @php
                            $tracking = $loan->defaulterTracking;
                        @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div>
                                <a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a>
                                @if ($loan->user?->phone_number) <span class="la-sub"><a class="la-nw" href="tel:{{ $loan->user->phone_number }}">{{ $loan->user->phone_number }}</a></span> @endif
                            </div></td>
                            <td data-label="{{ __('la_loan') }}"><div>
                                <span class="la-nw">{{ $loan->application_number }}</span>
                                <span class="la-sub la-nw">{{ __('lo_left_total', ['amount' => $money($loan->collectionSummary()['remaining'])]) }}</span>
                            </div></td>
                            <td data-label="{{ __('lo_late_amount') }}" class="num"><div>
                                <span class="money">{{ $money($loan->late_amount) }} CDF</span>
                                @if ($loan->late_penalties > 0) <span class="la-sub la-warn">{{ __('la_penalties', ['amount' => $money($loan->late_penalties)]) }}</span> @endif
                            </div></td>
                            <td data-label="{{ __('ad_delay') }}"><div>
                                <span class="sd-late">{{ __('ad_late_days', ['count' => $loan->late_days]) }}</span>@include('partials.past-end', ['days' => $loan->past_end_days])
                                <span class="la-sub">{{ $loan->last_paid ? __('lo_last_paid', ['date' => \Carbon\Carbon::parse($loan->last_paid)->format('d/m/Y')]) : __('lo_never_paid') }}</span>
                            </div></td>
                            <td data-label="{{ __('lo_follow') }}"><div>
                                {{ $steps[$tracking?->status ?? 'new'] }}
                                <span class="la-sub">{{ $tracking?->assignedTo?->name ?? __('not_assigned') }}</span>
                                @if ($tracking?->next_follow_up) <span class="la-sub la-nw">{{ __('lo_next', ['date' => $tracking->next_follow_up->format('d/m/Y')]) }}</span> @endif
                                @if ($tracking?->follow_up_notes) <span class="la-sub" title="{{ $tracking->follow_up_notes }}">{{ \Illuminate\Support\Str::limit($tracking->follow_up_notes, 40) }}</span> @endif
                            </div></td>
                            <td><div class="la-acts">
                                <button type="button" class="sd-btn" data-follow="{{ route('admin.loans.follow-up', $loan) }}" data-name="{{ $loan->user?->name }}">{{ __('lo_follow_do') }}</button>
                                <button type="button" class="sd-btn light" data-assign="{{ route('admin.loans.follow-up.assign', $loan) }}" data-name="{{ $loan->user?->name }}">{{ __('la_assign') }}</button>
                                <a class="sd-btn light" href="{{ route('admin.loans.show', $loan) }}" aria-label="{{ __('open') }} {{ $loan->application_number }}">{{ __('open') }}</a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $loans])
        @endif
    </div>
</div>

@include('admin.loans.partials.assign-modal', ['assignField' => 'assigned_to', 'assignText' => __('lo_assign_text')])

<div class="modal fade" id="follow-modal" tabindex="-1" aria-labelledby="follow-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content sd" method="POST" style="padding-top: 0">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="follow-title">{{ __('record_follow_up') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
            </div>
            <div class="modal-body">
                <p>{{ __('lo_follow_text') }} <strong id="follow-name"></strong></p>
                <label for="follow_up_notes" class="form-label">{{ __('follow_up_notes') }}</label>
                <textarea class="form-control mb-3" id="follow_up_notes" name="follow_up_notes" rows="4" maxlength="500" required placeholder="{{ __('follow_up_notes_placeholder') }}"></textarea>
                <label for="next_follow_up" class="form-label">{{ __('next_follow_up_date') }}</label>
                <input type="date" class="form-control" id="next_follow_up" name="next_follow_up" min="{{ now()->addDay()->toDateString() }}" style="min-height: 46px">
            </div>
            <div class="modal-footer">
                <button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button>
                <button type="submit" class="sd-btn">{{ __('save_follow_up') }}</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.querySelectorAll('[data-follow]').forEach(function (button) {
        button.addEventListener('click', function () {
            const modal = document.getElementById('follow-modal');
            modal.querySelector('form').action = button.dataset.follow;
            document.getElementById('follow-name').textContent = button.dataset.name;
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    });
</script>
@endpush
@endsection
