{{-- Who gives the receipt. $record: a payment or savings transaction --}}
@php
    $receiptSacco = $record->sacco ?? $record->user?->sacco;
    $contact = $receiptSacco?->contact() ?? [];
@endphp
<h2>{{ $receiptSacco?->name ?? config('app.name') }}</h2>
@if (! empty($contact['address']))<p>{{ $contact['address'] }}</p>@endif
@if ($line = implode(' | ', array_filter([$contact['phone'] ?? null, $contact['email'] ?? null])))<p>{{ $line }}</p>@endif
