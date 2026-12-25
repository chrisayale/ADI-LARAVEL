{{-- Opened by any button with data-assign (address) and data-name (member) --}}
<div class="modal fade" id="assign-modal" tabindex="-1" aria-labelledby="assign-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content sd" method="POST" style="padding-top: 0">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="assign-title">{{ __('assign_treasurer') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
            </div>
            <div class="modal-body">
                @if ($treasurers->isEmpty())
                    <p class="mb-0">{{ __('la_no_treasurer') }}</p>
                @else
                    <p>{{ $assignText ?? __('la_assign_text') }} <strong id="assign-name"></strong></p>
                    <label for="treasurer_id" class="form-label">{{ __('treasurer') }}</label>
                    <select class="form-select" id="treasurer_id" name="{{ $assignField ?? 'treasurer_id' }}" required style="min-height: 46px">
                        <option value="">{{ __('choose_treasurer') }}</option>
                        @foreach ($treasurers as $treasurer) <option value="{{ $treasurer->id }}">{{ $treasurer->name }}</option> @endforeach
                    </select>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button>
                @if ($treasurers->isEmpty())
                    <a class="sd-btn" href="{{ route('admin.users.create') }}">{{ __('ad_setup_treasurer') }}</a>
                @else
                    <button type="submit" class="sd-btn">{{ __('la_assign') }}</button>
                @endif
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.querySelectorAll('[data-assign]').forEach(function (button) {
        button.addEventListener('click', function () {
            const modal = document.getElementById('assign-modal');
            modal.querySelector('form').action = button.dataset.assign;
            const name = document.getElementById('assign-name');
            if (name) name.textContent = button.dataset.name;
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    });
</script>
@endpush
