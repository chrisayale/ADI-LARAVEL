@extends("layouts.app")

@section("title", __("add_zone"))

@section("content")
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __("add_zone") }}</h1>
        <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary">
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

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">{{ __("zone_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("name") is-invalid @enderror"
                               id="name" name="name" value="{{ old("name") }}" required
                               placeholder="{{ __("zone_name_placeholder") }}">
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="code" class="form-label">{{ __("zone_code") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase @error("code") is-invalid @enderror"
                               id="code" name="code" value="{{ old("code") }}" required
                               placeholder="{{ __("zone_code_placeholder") }}" maxlength="50">
                        <small class="text-muted">{{ __("zone_code_help") }}</small>
                        @error("code")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-12 mb-3">
                        <label for="description" class="form-label">{{ __("zone_description") }}</label>
                        <textarea class="form-control @error("description") is-invalid @enderror"
                                  id="description" name="description" rows="3"
                                  placeholder="{{ __("zone_description_placeholder") }}">{{ old("description") }}</textarea>
                        @error("description")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="form-check form-switch mt-4">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active"
                                   {{ old("is_active", true) ? "checked" : "" }}>
                            <label class="form-check-label" for="is_active">{{ __("zone_is_active") }}</label>
                        </div>
                    </div>
                </div>

                <hr class="mt-4">

                <div class="text-end">
                    <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary">{{ __("cancel") }}</a>
                    <button type="submit" class="btn btn-primary">{{ __("create_zone") }}</button>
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