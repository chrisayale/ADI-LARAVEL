{{-- resources/views/notifications/show.blade.php --}}
@extends('layouts.app')

@section('title', $notification->title)

@section('content')
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('msg_notification_details') }}</h1>
        <div>
            <a href="{{ route('notifications.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> {{ __('msg_back_to_notifications') }}
            </a>
            <button onclick="deleteNotification({{ $notification->id }})" class="btn btn-danger">
                <i class="fas fa-trash"></i> {{ __('msg_delete') }}
            </button>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Notification Content -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex align-items-center">
                    <div class="rounded-circle bg-{{ $notification->color }} text-white d-flex align-items-center justify-content-center mr-3"
                         style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <i class="fas {{ $notification->icon }}"></i>
                    </div>
                    <div>
                        <h5 class="mb-0 font-weight-bold">{{ $notification->title }}</h5>
                        <small class="text-muted">
                            {{ $notification->created_at->format('d/m/Y H:i') }}
                            @if($notification->isRead())
                                • {{ __('msg_read') }} {{ $notification->read_at->diffForHumans() }}
                            @else
                                • <span class="text-success">{{ __('msg_new') }}</span>
                            @endif
                        </small>
                    </div>
                </div>
                <div class="card-body">
                    <div class="p-3 bg-light rounded">
                        {!! nl2br(e($notification->message)) !!}
                    </div>

                    @if($notification->data)
                        <hr>
                        <h6 class="font-weight-bold">{{ __('msg_additional_data') }}</h6>
                        <dl class="bg-light p-3 rounded mb-0">
                            @foreach((array) $notification->data as $key => $value)
                                <dt>{{ __($key) }}</dt>
                                <dd>{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd>
                            @endforeach
                        </dl>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Sender Info -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('msg_sender_information') }}</h6>
                </div>
                <div class="card-body">
                    @if($notification->sender)
                        <div class="text-center mb-3">
                            @if($notification->sender->profile_photo)
                                <img src="{{ asset('storage/' . $notification->sender->profile_photo) }}"
                                     class="rounded-circle img-fluid" style="width: 100px; height: 100px; object-fit: cover;">
                            @else
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto"
                                     style="width: 100px; height: 100px; font-size: 2.5rem;">
                                    {{ strtoupper(substr($notification->sender->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>
                        <h5 class="text-center">{{ $notification->sender->name }}</h5>
                        <p class="text-center text-muted mb-0">{{ $notification->sender->email }}</p>
                        @if($notification->sender->hasRole('admin'))
                            <p class="text-center"><span class="badge badge-primary">{{ __('msg_administrator') }}</span></p>
                        @elseif($notification->sender->hasRole('treasurer'))
                            <p class="text-center"><span class="badge badge-info">{{ __('msg_treasurer') }}</span></p>
                        @endif
                    @else
                        <div class="text-center">
                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center mx-auto mb-3"
                                 style="width: 100px; height: 100px; font-size: 2.5rem;">
                                <i class="fas fa-robot"></i>
                            </div>
                            <h5>{{ __('msg_system_notification') }}</h5>
                            <p class="text-muted">{{ __('msg_automated_system_message') }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Notification Info -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('msg_details') }}</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <th>{{ __('msg_type_2') }}</th>
                            <td>
                                <span class="badge badge-{{ $notification->color }} p-2">
                                    {{ __('notification_type_' . $notification->type) }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>{{ __('msg_status_2') }}</th>
                            <td>
                                @if($notification->isRead())
                                    <span class="badge badge-success p-2">{{ __('msg_read') }}</span>
                                    <br><small class="text-muted">{{ $notification->read_at->translatedFormat('d M Y H:i') }}</small>
                                @else
                                    <span class="badge badge-warning p-2">{{ __('msg_unread_2_2') }}</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>{{ __('msg_received') }}</th>
                            <td>{{ $notification->created_at->translatedFormat('d M Y H:i') }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('msg_notification_id') }}</th>
                            <td><small class="text-muted">{{ $notification->id }}</small></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Actions -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('msg_actions') }}</h6>
                </div>
                <div class="card-body">
                    @if(!$notification->isRead())
                        <form action="{{ route('notifications.mark-read', $notification->id) }}" method="POST" class="d-inline-block w-100 mb-2">
                            @csrf
                            <button type="submit" class="btn btn-success btn-block">
                                <i class="fas fa-check"></i> {{ __('msg_mark_as_read') }}
                            </button>
                        </form>
                    @endif

                    <button onclick="deleteNotification({{ $notification->id }})" class="btn btn-danger btn-block">
                        <i class="fas fa-trash"></i> {{ __('msg_delete_notification') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Form (Hidden) -->
<form id="delete-notification-form" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script>
    function deleteNotification(id) {
        if (confirm(@json(__('msg_delete_this_notification')))) {
            const form = document.getElementById('delete-notification-form');
            form.action = `/notifications/${id}`;
            form.submit();
        }
    }
</script>
@endpush
