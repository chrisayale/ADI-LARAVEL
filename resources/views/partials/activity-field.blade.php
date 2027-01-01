{{-- The activity of a member: the list of the FC, or "other" with words; needs partials.form-styles. $current: what is saved, $needed: new member --}}
@php
    $activities = \App\Support\Activities::of(\App\Support\TenantContext::get());
    $other = \App\Support\Activities::OTHER;
    $free = filled($current) && ! in_array($current, $activities, true);
    $isOther = old('activity', $free ? $other : $current) === $other;
@endphp
<x-field name="activity" :label="__('biz_activity')" :value="$free ? $other : $current" :blank="__('biz_choose')" :options="array_combine($activities, $activities) + [$other => __('biz_other')]" :required="$needed" />
<fieldset id="activity-other" @if (! $isOther) hidden disabled @endif>
    <x-field name="activity_other" :label="__('biz_which')" :value="$free ? $current : null" required maxlength="100" autocomplete="off" />
</fieldset>
@push('scripts')
<script>
document.getElementById('activity').addEventListener('change', function () {
    const other = document.getElementById('activity-other');
    other.hidden = other.disabled = this.value !== {{ \Illuminate\Support\Js::from($other) }};
    if (!other.hidden) document.getElementById('activity_other').focus();
});
</script>
@endpush
