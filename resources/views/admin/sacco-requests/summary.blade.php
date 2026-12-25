<section class="sd-box">
    <h2>{{ __('rv_summary') }}</h2>
    @include('partials.details', ['facts' => [
        __('sacco_name') => $requestSacco->name,
        __('official_mobile_money_number') => $requestSacco->phone_number,
        __('sr_step_location') => collect([$requestSacco->city_village, $requestSacco->territory, $requestSacco->province])->filter()->implode(', '),
        __('rv_applicant') => collect([$requestSacco->applicant_name, $requestSacco->applicant_phone])->filter()->implode(' · '),
    ]])
</section>
