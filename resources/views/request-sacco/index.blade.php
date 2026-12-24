@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0">{{ __('my_sacco_requests') }}</h2>
        <a href="{{ route('request-sacco.create') }}" class="btn btn-primary">{{ __('request_sacco_title') }}</a>
    </div>

    @forelse ($requests as $req)
        <div class="card mb-2">
            <div class="card-body d-flex justify-content-between align-items-start">
                <div>
                    <strong>{{ $req->name }}</strong>
                    <div class="text-muted small">{{ $req->created_at->format('d/m/Y H:i') }}</div>
                    @if ($req->status === 'rejected' && $req->rejection_reason)
                        <div class="small text-danger">{{ $req->rejection_reason }}</div>
                    @endif
                </div>
                <span class="badge bg-{{ ['pending' => 'warning', 'approved' => 'success'][$req->status] ?? 'danger' }}">
                    {{ translate_status($req->status) }}
                </span>
            </div>
        </div>
    @empty
        <p class="text-muted">{{ __('no_sacco_request_yet') }}</p>
    @endforelse
</div>
@endsection
