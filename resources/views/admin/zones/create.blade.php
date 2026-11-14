@extends("layouts.app")

@section("title", __("add_zone"))

@section("content")
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __("add_zone") }}</h1>
        <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary" style="min-height: 44px;">
            <i class="fas fa-arrow-left"></i> {{ __("back_to_list") }}
        </a>
    </div>

    <!-- Error Message -->
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Create Form -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("zone_information") }}</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route("admin.zones.store") }}">
                @csrf

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label">{{ __("zone_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("name") is-invalid @enderror"
                               id="name" name="name" value="{{ old("name") }}" required
                               placeholder="{{ __("zone_name_placeholder") }}" style="min-height: 44px;">
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="code" class="form-label">{{ __("zone_code") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase @error("code") is-invalid @enderror"
                               id="code" name="code" value="{{ old("code") }}" required
                               placeholder="{{ __("zone_code_placeholder") }}" maxlength="50" style="min-height: 44px;">
                        <small class="text-muted">{{ __("zone_code_help") }}</small>
                        @error("code")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">{{ __("zone_description") }}</label>
                        <textarea class="form-control @error("description") is-invalid @enderror"
                                  id="description" name="description" rows="3"
                                  placeholder="{{ __("zone_description_placeholder") }}" style="min-height: 44px;">{{ old("description") }}</textarea>
                        @error("description")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-check form-switch mt-2">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active"
                                   {{ old("is_active", true) ? "checked" : "" }}>
                            <label class="form-check-label" for="is_active">{{ __("zone_is_active") }}</label>
                        </div>
                    </div>
                </div>

                <hr class="mt-4">

                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
                    <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">{{ __("cancel") }}</a>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px; min-width: 44px;">{{ __("create_zone") }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push("scripts")
<script>
    // Auto-uppercase code input
    document.getElementById("code")?.addEventListener("input", function() {
        this.value = this.value.toUpperCase();
    });

    // Auto-clear validation errors when typing
    document.querySelectorAll("input, select, textarea").forEach(input => {
        input.addEventListener("input", function() {
            this.classList.remove("is-invalid");
        });
    });
</script>
@endpush

@push('styles')
<style>
    /* Touch-friendly buttons on mobile */
    @media (max-width: 767.98px) {
        .btn {
            min-height: 44px;
        }
        .btn-sm {
            min-height: 36px;
        }
        .btn-lg {
            min-height: 52px;
        }
        .form-control {
            min-height: 44px;
        }
        .form-select {
            min-height: 44px;
        }
        .form-check-input {
            min-height: 20px;
            min-width: 20px;
        }
    }
</style>
@endpush