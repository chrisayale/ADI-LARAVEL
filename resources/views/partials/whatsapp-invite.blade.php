@if ($invite = \App\Services\WhatsApp\Contacts::invitation($user ?? null))
<div class="container-fluid px-4 pt-3">
    <div class="alert alert-info permanent-note mb-0 d-flex flex-wrap align-items-center justify-content-between gap-3" role="status">
        <div style="max-width: 70ch">
            <strong>{{ __('wa_invite_title', ['name' => $user->name]) }}</strong><br>
            {{ __('wa_invite_text') }}<br>
            <a href="{{ $invite['link'] }}" target="_blank" rel="noopener" style="word-break: break-all">{{ $invite['link'] }}</a>
        </div>
        <a class="btn btn-success d-inline-flex align-items-center" style="min-height: 44px" href="{{ $invite['share'] }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp me-2" aria-hidden="true"></i>{{ __('wa_invite_share') }}</a>
    </div>
</div>
@endif
