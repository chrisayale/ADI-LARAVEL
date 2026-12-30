{{-- $members; $selected: ids already chosen; $hands: hands by id, for a tontine --}}
@php $selected = array_map('intval', (array) old('members', $selected ?? [])); @endphp
<section class="sd-box">
    <h2>{{ __('gr_members') }}</h2>
    <p class="fm-intro">{{ $text }}</p>
    @if ($members->isEmpty())<p class="sd-done">{{ __('gr_no_member') }}</p>
    @else
        <label for="gr-find">{{ __('gr_find') }}</label>
        <input class="fm-input" type="search" id="gr-find" autocomplete="off">
        <div class="gr-pick" id="gr-pick">
            @foreach ($members as $member)@isset($hands)<div class="gr-hand">@endisset<label><input type="checkbox" name="members[]" value="{{ $member->id }}" @checked(in_array($member->id, $selected, true))><span>{{ $member->name }}</span><small>{{ $member->membership_number }}</small></label>@isset($hands)<small aria-hidden="true">{{ __('tn_hands_short') }}</small><input class="fm-input gr-small" type="number" min="1" max="{{ \App\Models\Tontine::MAX_HANDS }}" name="hands[{{ $member->id }}]" value="{{ old("hands.{$member->id}", $hands[$member->id] ?? 1) }}" aria-label="{{ __('tn_hands') }} {{ $member->name }}"></div>@endisset @endforeach
        </div>
        <p class="gr-count" aria-live="polite"><span id="gr-count">0</span> {{ __('gr_chosen') }}</p>
        @error('hands.*')<p class="fm-error">{{ $message }}</p>@enderror
        @error('members')<p class="fm-error">{{ $message }}</p>@enderror
    @endif
</section>
@push('scripts')
<script>
{
    const list = document.getElementById('gr-pick'), find = document.getElementById('gr-find');
    if (list) {
        const plain = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const count = () => {
            document.getElementById('gr-count').textContent = list.querySelectorAll(':checked').length;
            list.querySelectorAll('.gr-hand').forEach((row) => row.lastElementChild.disabled = ! row.querySelector(':checked')); // hands only for those chosen
        };
        find.addEventListener('input', () => { for (const row of list.children) row.style.display = plain(row.textContent).includes(plain(find.value.trim())) ? '' : 'none'; });
        find.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
        list.addEventListener('change', count);
        count();
    }
}
</script>
@endpush
