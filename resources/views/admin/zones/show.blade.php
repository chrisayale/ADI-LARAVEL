@extends("layouts.app")

@section("title", __("zone_details", ["name" => $zone->name]))

@section("content")
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-map-marked-alt me-2"></i> {{ __("zone_details") }}
        </h1>
        <div>
            <a href="{{ route("admin.zones.edit", $zone) }}" class="btn btn-primary">
                <i class="fas fa-edit"></i> {{ __("edit") }}
            </a>
            <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> {{ __("back_to_list") }}
            </a>
        </div>
    </div>

    <!-- Zone Info Card -->
    <div class="row mb-4">
        <div class="col-xl-6 col-md-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("zone_information") }}</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __("zone_name") }}</dt>
                        <dd class="col-sm-9">{{ $zone->name }}</dd>

                        <dt class="col-sm-3">{{ __("zone_code") }}</dt>
                        <dd class="col-sm-9"><code>{{ $zone->code }}</code></dd>

                        <dt class="col-sm-3">{{ __("zone_description") }}</dt>
                        <dd class="col-sm-9">{{ $zone->description ?? __("n_a") }}</dd>

                        <dt class="col-sm-3">{{ __("status") }}</dt>
                        <dd class="col-sm-9">
                            <span class="badge bg-{{ $zone->is_active ? "success" : "secondary" }} px-3 py-2">
                                {{ $zone->is_active ? __("active") : __("inactive") }}
                            </span>
                        </dd>

                        <dt class="col-sm-3">{{ __("sacco") }}</dt>
                        <dd class="col-sm-9">
                            @if($zone->sacco)
                                {{ $zone->sacco->name }} @if($zone->sacco->code) ({{ $zone->sacco->code }}) @endif
                            @else
                                <span class="text-muted">{{ __("not_assigned") }}</span>
                            @endif
                        </dd>

                        <dt class="col-sm-3">{{ __("created_at") }}</dt>
                        <dd class="col-sm-9">{{ $zone->created_at->format("d M Y H:i") }}</dd>

                        <dt class="col-sm-3">{{ __("updated_at") }}</dt>
                        <dd class="col-sm-9">{{ $zone->updated_at->format("d M Y H:i") }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-md-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header bg-info text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("statistics") }}</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __("collectors_count") }}</dt>
                        <dd class="col-sm-8">{{ $zone->collectors_count ?? 0 }}</dd>

                        <dt class="col-sm-4">{{ __("members_count") }}</dt>
                        <dd class="col-sm-8">{{ $zone->members_count ?? 0 }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- Collectors in this Zone -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("collectors_in_zone") }}</h6>
        </div>
        <div class="card-body">
            @if($zone->collectors->isEmpty())
                <div class="text-center py-4">
                    <i class="fas fa-users fa-2x text-muted mb-2"></i>
                    <p class="text-muted">{{ __("no_collectors_assigned") }}</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __("collector") }}</th>
                                <th>{{ __("employee_id") }}</th>
                                <th>{{ __("phone_number") }}</th>
                                <th>{{ __("status") }}</th>
                                <th>{{ __("actions") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($zone->collectors as $index => $collector)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if($collector->profile_photo)
                                            <img src="{{ asset("storage/" . $collector->profile_photo) }}"
                                                 class="rounded-circle me-2" width="40" height="40">
                                        @else
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2"
                                                 style="width: 40px; height: 40px;">
                                                {{ strtoupper(substr($collector->name, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div>
                                            <strong>{{ $collector->name }}</strong><br>
                                            <small class="text-muted">{{ $collector->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td><code>{{ $collector->employee_id }}</code></td>
                                <td>{{ $collector->phone_number }}</td>
                                <td>
                                    <span class="badge bg-{{ $collector->status === "active" ? "success" : ($collector->status === "inactive" ? "warning" : ($collector->status === "suspended" ? "danger" : "secondary")) }} px-3 py-2">
                                        {{ translate_status($collector->status) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route("admin.collectors.show", $collector) }}" class="btn btn-sm btn-info" title="{{ __("view") }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection